/**
 * Vue island runtime: component registry, mounter and lifecycle management.
 *
 * Components are registered platform-wide by PascalCase name and mounted as
 * independent Vue apps ("islands") on their kebab-case tag or on
 * [data-vue-component] mount points. Mounting is driven by ui.additions, so
 * islands inherit every code path that applies additions today: initial page
 * load, pjax navigation, modals, stream loading and widget reloads.
 *
 * See docs/develop/ui-js-vuejs.md
 */
humhub.module('vue', function (module, require, $) {
    var additions = require('ui.additions');
    var i18n = require('i18n');
    var client = require('client');
    var urlModule = require('url');
    // Built directly into humhub.core.js (not a separate humhub.module()),
    // so it is always available by the time this module's factory runs —
    // unlike ui.modal below, no ordering caveat applies here.
    var event = require('event');

    // PascalCase, e.g. LikeButton, HButton, PDFViewer — validated further below
    // against the tag toTagName() derives from it (must contain a dash).
    var NAME_PATTERN = /^[A-Z][A-Za-z0-9]*$/;

    var components = {}; // name -> component definition
    var tagNames = {};   // tag  -> name
    var apps = new Map(); // root element -> mounted Vue app, or a unique reservation token while mounting
    var pending = new Map(); // root element -> in-flight mount promise

    // `components` above is a plain object, not reactive — a Vue computed() reading
    // isRegistered() (see below) would otherwise never know a component it once found
    // missing has since registered. Bumped once per successful register() call; reading
    // `.count` from inside isRegistered() is what lets a computed track it as a
    // dependency, the same trick used for `slots` below. See ExtensionSlot.vue's
    // "components registry itself is NOT reactive" docblock note for the full picture.
    var componentsGeneration = Vue.reactive({ count: 0 });

    // slotName -> [{id, component, sortOrder, order}] in registration order (see
    // registerSlotComponent()). A genuine Vue.reactive() store (not just a generation counter
    // like the one above): ExtensionSlot.vue reads getSlotComponents() from inside a
    // computed(), and this needs to re-evaluate not only when an existing slot gains/loses
    // entries but also the very first time a brand new slot name is ever registered —
    // plain-object property adds are exactly what Vue 3's reactive() proxy tracks (unlike Vue 2).
    var slots = Vue.reactive({});
    var slotRegistrationSeq = 0; // registration order tiebreaker, see getSlotComponents()
    // slotName -> [entryId, ...] ids removed via removeSlotComponent() — separate from `slots`
    // for the same reason `menuRemovals` below is separate from `menuEntries`: a removal must
    // keep suppressing an entry registered under that id afterwards.
    var slotRemovals = Vue.reactive({});

    // menuId -> [entry, ...] in registration order (see registerMenuEntry()) — a genuine
    // Vue.reactive() store, same reasoning as `slots` above (DropdownMenu.vue reads
    // getMenuEntries() from inside a computed, and a brand new menuId's first entry must be
    // picked up just like a brand new slot name's first entry is).
    var menuEntries = Vue.reactive({});
    // menuId -> [entryId, ...] ids removed via removeMenuEntry() — kept separate from
    // `menuEntries` itself (rather than deleting from it) because a removal must also
    // suppress a caller's own BUILT-IN entry (passed to DropdownMenu's `entries` prop, never
    // registered here at all) and must keep suppressing an entry re-registered under the same
    // id afterwards — see registerMenuEntry()'s and removeMenuEntry()'s own docblocks.
    var menuRemovals = Vue.reactive({});

    // filter type -> component name (see registerFilterType()) — a genuine Vue.reactive()
    // store, same reasoning as `slots` above (FilterBar.vue reads getFilterType() while
    // rendering, and a type registered after the bar mounted must be picked up).
    var filterTypes = Vue.reactive({});
    // Rendered by FilterBar.vue itself, never through the registry.
    var CORE_FILTER_TYPES = ['text', 'select', 'picker', 'tags', 'checkbox'];

    // picker source name -> factory (see registerPickerSource()). A plain object: sources are
    // looked up when a picker mounts, never while rendering.
    var pickerSources = {};
    // picker image type -> { component, toProps } (see registerPickerImage()) — reactive, as
    // `filterTypes`: PickerImage reads it while rendering, and a type registered after a
    // picker mounted (a module bundle loading late) must be picked up.
    var pickerImages = Vue.reactive({});
    // Rendered by PickerImage.vue itself, never through the registry.
    var CORE_PICKER_IMAGES = ['icon', 'color', 'url'];

    // id -> {accepts, upload} (see registerUploadHandler())
    var uploadHandlers = {};

    // A reservation token (see mountElement) is a plain {} — only a real
    // mounted Vue app instance has an `unmount` function. Used everywhere an
    // `apps` entry needs to be treated as "not actually mounted yet".
    var isMountedApp = function (value) {
        return !!value && typeof value.unmount === 'function';
    };

    // module.log is attached by the core only at the ready sweep, but register()
    // already runs at script-load time — fall back to the console until then.
    // module.log briefly equals this exported object itself (module.export
    // assigns it), so guard against self-reference.
    var log = {};
    var logSafe = function (level, args) {
        var attached = (module.log && module.log !== log) ? module.log : null;
        if (attached && typeof attached[level] === 'function') {
            attached[level].apply(attached, args);
        } else if (typeof console !== 'undefined' && typeof console[level] === 'function') {
            console[level].apply(console, args);
        }
    };
    ['error', 'warn', 'info', 'debug'].forEach(function (level) {
        log[level] = function () {
            logSafe(level, arguments);
        };
    });

    var toTagName = function (name) {
        return name
            // word boundary: lowercase/digit followed by uppercase (likeButton -> like-Button)
            .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
            // word boundary inside a run of capitals, before the run's last letter
            // starts a new (lowercase-led) word (PDFViewer -> PDF-Viewer)
            .replace(/([A-Z])([A-Z][a-z])/g, '$1-$2')
            .toLowerCase();
    };

    var VUE_ADDITION_ID = 'vue-components';
    var vueAdditionRegistered = false;

    var applyMount = function ($match) {
        $match.each(function () {
            mountElement(this);
        });
    };

    var registerMountPoint = function (tag, name) {
        var selector = tag + ', [data-vue-component="' + name + '"]';

        if (!vueAdditionRegistered) {
            vueAdditionRegistered = true;
            // Registering an addition after page init applies it to the current
            // document immediately, which mounts any mount points already waiting
            // in the DOM ("HTML first, script afterwards" ordering is safe).
            additions.register(VUE_ADDITION_ID, selector, applyMount);
            return;
        }

        // Every component shares a single addition id so applyTo() — run on
        // every pjax navigation, modal open and stream/widget reload — does
        // one DOM query total, not one per registered component (see
        // humhub.ui.additions.js applyTo(), which calls module.apply(), i.e.
        // one .find() per id in _order).
        //
        // Deliberately NOT using extend()'s own `applyOnInit` to reproduce the
        // "immediate apply for late registration" behavior above: as of this
        // writing humhub.ui.additions.js:352 calls `module.apply('body', id)`
        // with a plain string instead of `$('body')`, and apply() unconditionally
        // does `$element.find(...)` — so applyOnInit throws
        // ("body".find is not a function) the moment it fires on an extended
        // addition. Mounting the newly-added selector's own waiting elements
        // directly below sidesteps that bug while still keeping one
        // consolidated addition id for every future sweep.
        additions.register(VUE_ADDITION_ID, selector, applyMount, { extend: true });

        if (humhub.initialized) {
            $(document.body).find(selector).addBack(selector).each(function () {
                mountElement(this);
            });
        }
    };

    var register = function (name, component) {
        if (!NAME_PATTERN.test(name) || toTagName(name).indexOf('-') === -1) {
            log.error('Invalid Vue component name "' + name + '" — PascalCase producing a dashed tag name required');
            return;
        }

        if (components[name]) {
            // Module artifacts re-execute on every ajax response that re-emits
            // their <script> tag — yii only dedups STATIC_DEPENDS bundles, so a
            // Vue component's own bundle (loaded via a regular asset bundle,
            // not STATIC_DEPENDS) runs its register() call again on every pjax
            // navigation, modal open, stream load-more, etc. That is normal
            // and expected, not an error — log it at debug level only.
            log.debug('Vue component "' + name + '" is already registered — skipping re-registration');
            return;
        }

        var tag = toTagName(name);
        if (tagNames[tag]) {
            log.error('Vue component "' + name + '" derives tag <' + tag + '>, which is already used by "' + tagNames[tag] + '"');
            return;
        }

        components[name] = component;
        tagNames[tag] = name;

        // Make the component available to islands that mounted earlier —
        // registered components are global in every island app (see mountElement).
        apps.forEach(function (app) {
            if (isMountedApp(app)) {
                app.component(name, component);
            }
        });

        registerMountPoint(tag, name);

        // See componentsGeneration's own declaration comment above.
        componentsGeneration.count++;
    };

    var isRegistered = function (name) {
        // Read for dependency tracking only — see componentsGeneration's declaration
        // comment above. `components` itself is a plain object and is never read here.
        void componentsGeneration.count;

        return !!components[name];
    };

    /**
     * The array `store[key]` of one of the reactive registries above (`slots`, `menuEntries`,
     * and their removal sets), created on first use.
     *
     * Not `store[key] || (store[key] = [])`: that assignment expression evaluates to the RAW
     * array literal on its right-hand side, not the reactive proxy the store's own `get` trap
     * hands back on a subsequent read — Vue only wraps a freshly-assigned plain array reactively
     * the next time it is READ off the reactive object, not at assignment time. The first
     * `.push()` for a brand new key would otherwise land on that raw array, invisible to any
     * synchronous watcher/computed already tracking `store[key]`.
     */
    // Bumped whenever translations requested by translationsReady() have arrived, so the
    // computeds that left an entry out until then (ExtensionSlot, DropdownMenu) re-evaluate.
    var translationsGeneration = Vue.reactive({ count: 0 });
    var requestedCategories = new Set();
    var failedCategories = new Set();

    /**
     * Whether the translations of the categories are loaded, for an entry of another module
     * rendered inside an island (a slot component, a menu entry): the island only preloads the
     * categories of its top-level component. Loads the missing ones (batched, see `i18n.preload`);
     * reactive, so a computed calling it re-evaluates once they are there.
     *
     * @param {string[]|undefined} categories
     * @returns {boolean}
     */
    var translationsReady = function (categories) {
        // Read inside a computed: the dependency on the arrival of requested translations
        void translationsGeneration.count;
        var missing = (categories || []).filter(function (category) {
            return !i18n.isLoaded(category);
        });
        if (!missing.length) {
            return true;
        }
        var toRequest = missing.filter(function (category) {
            return !requestedCategories.has(category);
        });
        if (toRequest.length) {
            toRequest.forEach(function (category) {
                requestedCategories.add(category);
            });
            var arrived = function () {
                translationsGeneration.count++;
            };
            i18n.preload(toRequest).then(arrived, function (error) {
                // Shown in the source language rather than not at all
                log.warn('Translation preload failed for ' + toRequest.join(', '), error);
                toRequest.forEach(function (category) {
                    requestedCategories.delete(category);
                    failedCategories.add(category);
                });
                arrived();
            });
        }
        return missing.every(function (category) {
            return failedCategories.has(category);
        });
    };

    var componentCategories = function (name) {
        var component = name && components[name];
        return component ? component.i18nCategories : undefined;
    };

    var registryList = function (store, key) {
        if (!store[key]) {
            store[key] = [];
        }

        return store[key];
    };

    /**
     * Adds `entry` to `list`, or replaces the entry with the same `id` IN PLACE (not remove +
     * push) — which keeps that id's position among entries sharing a sortOrder stable across
     * an override instead of bumping it to the back. Shared by slot and menu entries.
     */
    var upsertById = function (list, entry) {
        var existingIndex = list.findIndex(function (e) { return e.id === entry.id; });
        if (existingIndex === -1) {
            list.push(entry);
        } else {
            list.splice(existingIndex, 1, entry);
        }

        return existingIndex;
    };

    /**
     * Records the removal of `id` under `key` in one of the removal sets (`slotRemovals`,
     * `menuRemovals`). Shared by `removeSlotComponent()` and `removeMenuEntry()`.
     */
    var recordRemoval = function (store, key, id) {
        var removed = registryList(store, key);
        if (removed.indexOf(id) === -1) {
            removed.push(id);
        }
    };

    /**
     * Registers `componentName` (by its registered NAME, not the component object itself —
     * it does NOT need to be registered yet, see below) to render inside every
     * `<ExtensionSlot name="slotName">` for the given `slotName`.
     *
     * - `options.id` (default: `componentName`) identifies the entry within the slot, as a
     *   menu entry's `id` does (see `registerMenuEntry()`): registering the same
     *   (slotName, id) pair again REPLACES the existing entry in place — its component and
     *   sortOrder — which is how a module overrides another module's (or core's own) entry,
     *   and why artifact scripts legitimately re-executing (see `register()` above) stay
     *   harmless. `removeSlotComponent()` suppresses an entry by id.
     * - `options.sortOrder` (default 100) controls render order within the slot, lowest
     *   first; entries sharing a sortOrder render in registration order.
     * - The component does not need to be registered (via `register()`) at the time this
     *   is called — module artifacts can load, and therefore register slot entries, in any
     *   order relative to the component's own artifact. `ExtensionSlot` only renders entries
     *   whose component is currently registered (see `isRegistered()`/`getSlotComponents()`
     *   below and ExtensionSlot.vue), and picks up the rest reactively once they do register.
     */
    var registerSlotComponent = function (slotName, componentName, options) {
        if (typeof slotName !== 'string' || !slotName) {
            log.error('Invalid extension slot name "' + slotName + '" — must be a non-empty string');
            return;
        }

        if (!NAME_PATTERN.test(componentName)) {
            log.error('Invalid Vue component name "' + componentName + '" for extension slot "' + slotName + '" — PascalCase required');
            return;
        }

        var id = componentName;
        if (options && options.id !== undefined) {
            if (typeof options.id !== 'string' || !options.id) {
                log.error('Invalid entry id "' + options.id + '" for extension slot "' + slotName + '" — must be a non-empty string');
                return;
            }
            id = options.id;
        }

        if (!components[componentName]) {
            log.debug('Component "' + componentName + '" registered for extension slot "' + slotName + '" is not a registered Vue component (yet) — it will appear once it registers');
        }

        var entries = registryList(slots, slotName);
        var existing = entries.find(function (entry) { return entry.id === id; });
        upsertById(entries, {
            id: id,
            component: componentName,
            sortOrder: (options && typeof options.sortOrder === 'number') ? options.sortOrder : 100,
            // A replacement keeps the replaced entry's place among equal sortOrders.
            order: existing ? existing.order : slotRegistrationSeq++,
        });
    };

    /**
     * Records that the entry `entryId` of slot `slotName` must not render — the counterpart
     * to `removeMenuEntry()`, with the same semantics: it applies to an entry registered
     * before or after the call (the core's own included, which register like any module's),
     * reactively, and permanently — there is no "un-remove", so a module removing an id does
     * not race load order against the module registering it. A toggleable presence belongs
     * into the entry's component (render nothing) instead.
     */
    var removeSlotComponent = function (slotName, entryId) {
        if (typeof slotName !== 'string' || !slotName) {
            log.error('Invalid extension slot name "' + slotName + '" — must be a non-empty string');
            return;
        }

        if (typeof entryId !== 'string' || !entryId) {
            log.error('Invalid entry id to remove from extension slot "' + slotName + '" — must be a non-empty string');
            return;
        }

        recordRemoval(slotRemovals, slotName, entryId);
    };

    /**
     * Returns the entries registered for `slotName` (see `registerSlotComponent()`), without
     * the removed ones (`removeSlotComponent()`), sorted by sortOrder then registration order —
     * `{id, component, sortOrder}`, in render order. Called from ExtensionSlot.vue's computed,
     * so a reactive effect (e.g. a mounted island's render) that calls this re-runs on every
     * future registration or removal for this slot, including the very first one for a slot
     * name with none yet.
     */
    var getSlotComponents = function (slotName) {
        var entries = slots[slotName] || [];
        var removed = slotRemovals[slotName] || [];

        // Reading the registry generation: a component registered later brings its categories
        void componentsGeneration.count;

        return entries
            .filter(function (entry) {
                return removed.indexOf(entry.id) === -1
                    // An entry of another module waits for the translations of its component
                    && translationsReady(componentCategories(entry.component));
            })
            .sort(function (a, b) {
                return a.sortOrder - b.sortOrder || a.order - b.order;
            })
            .map(function (entry) {
                return { id: entry.id, component: entry.component, sortOrder: entry.sortOrder };
            });
    };

    /**
     * TEST-ONLY seam, the slot counterpart of `resetMenuRegistry()` (see there): wipes every
     * `registerSlotComponent()`/`removeSlotComponent()` registration of every slot. Not part of
     * the documented API — call only from a test's `beforeEach`/`afterEach`.
     */
    var resetSlotRegistry = function () {
        Object.keys(slots).forEach(function (slotName) {
            delete slots[slotName];
        });
        Object.keys(slotRemovals).forEach(function (slotName) {
            delete slotRemovals[slotName];
        });
    };

    /**
     * Registers (or overrides) one entry of a data-driven menu — the array-of-entries
     * counterpart to `registerSlotComponent()`'s free-form slots, modeled on the server-side
     * `humhub\widgets\menu\Menu` API (`addEntry()`/`removeEntry()`, entries with an
     * `id` and a `sortOrder`) module devs already know. `DropdownMenu.vue`'s `menuId`/`entries`
     * props read this registry (see `getMenuEntries()` below) to resolve what a given menu
     * actually renders. See docs/develop/ui-js-vuejs-extensions.md, "Menu entries".
     *
     * `entry` shape:
     *  - `id` (required) — unique per `menuId`. Registering the same (menuId, id) pair again
     *    REPLACES the existing entry in place (same position, for sort-tie purposes) — this is
     *    the supported override mechanism, as for `registerSlotComponent()`'s `id`. A module
     *    intentionally replacing another module's (or core's
     *    own) entry registers under that same id.
     *  - `label` (string, or `(context) => string`) — required unless `component` is given.
     *  - `icon` (string, optional) — an icon name in the same namespace
     *    `humhub\widgets\Icon::get()` uses (e.g. `'pencil'`), rendered as
     *    `<i class="ti ti-<icon>">` — the plain Tabler class the rest of the app's
     *    hand-authored (non-`Button`-widget) markup already uses for icons (see
     *    `CommentEntry.vue`'s edited-marker icon).
     *  - `sortOrder` (number, default `1000`) — ascending, like PHP menu entries.
     *  - `condition` (`(context) => boolean`, optional) — omit to always show.
     *  - `onClick` (`(context) => void`, optional) — ignored when `component` is set.
     *  - `component` (string, optional) — a name registered via `register()`; when set, this
     *    entry renders that component instead of the built-in `<a class="dropdown-item">`,
     *    passed a single `context` prop (not spread, unlike `ExtensionSlot`'s `v-bind`) —
     *    `label`/`icon`/`onClick` are ignored. Required unless `label` is given.
     *  - `i18nCategories` (string[], optional) — the categories the label translates with
     *    (`() => i18n.t('MyModule.base', 'Report')`): the entry shows once they are loaded.
     *
     * Validation failures (missing `menuId`, missing/non-unique-shaped `entry.id`, or neither
     * `label` nor `component` given) log at error level and register nothing — the same
     * "malformed call is a bug in the caller, not tolerable input" stance `register()` and
     * `registerSlotComponent()` take on their own required arguments.
     */
    var registerMenuEntry = function (menuId, entry) {
        if (typeof menuId !== 'string' || !menuId) {
            log.error('Invalid menu id "' + menuId + '" — must be a non-empty string');
            return;
        }

        if (!entry || typeof entry !== 'object') {
            log.error('Invalid menu entry for menu "' + menuId + '" — an entry object is required');
            return;
        }

        if (typeof entry.id !== 'string' || !entry.id) {
            log.error('Invalid menu entry id for menu "' + menuId + '" — entry.id must be a non-empty string');
            return;
        }

        var hasLabel = typeof entry.label === 'string' || typeof entry.label === 'function';
        var hasComponent = typeof entry.component === 'string' && entry.component !== '';
        if (!hasLabel && !hasComponent) {
            log.error('Invalid menu entry "' + entry.id + '" for menu "' + menuId + '" — either label or component is required');
            return;
        }

        var resolved = {
            id: entry.id,
            label: entry.label,
            icon: entry.icon || null,
            sortOrder: typeof entry.sortOrder === 'number' ? entry.sortOrder : 1000,
            condition: typeof entry.condition === 'function' ? entry.condition : null,
            onClick: typeof entry.onClick === 'function' ? entry.onClick : null,
            component: hasComponent ? entry.component : null,
            i18nCategories: Array.isArray(entry.i18nCategories) ? entry.i18nCategories.slice() : [],
        };

        upsertById(registryList(menuEntries, menuId), resolved);
    };

    /**
     * Records that `entryId` of menu `menuId` must not render, regardless of whether it came
     * from a `registerMenuEntry()` call or is one of the consuming component's own BUILT-IN
     * entries (passed via `DropdownMenu`'s `entries` prop, never registered here at all) —
     * `DropdownMenu`'s resolution pipeline cross-references both against this same removal set
     * by id. See `getMenuEntries()` and docs/develop/ui-js-vuejs-extensions.md, "Menu entries".
     *
     * Removals are permanent and win over later registrations of the same id: there is no
     * "un-remove". A module that decides an id should never appear again does not have to race
     * load order against a module that might (re-)register it afterwards — whichever order the
     * two calls happen in, the removal wins. Modules that need a *toggleable* presence should
     * use `condition` on their own entry instead of remove/re-register.
     */
    var removeMenuEntry = function (menuId, entryId) {
        if (typeof menuId !== 'string' || !menuId) {
            log.error('Invalid menu id "' + menuId + '" — must be a non-empty string');
            return;
        }

        if (typeof entryId !== 'string' || !entryId) {
            log.error('Invalid menu entry id to remove from menu "' + menuId + '" — must be a non-empty string');
            return;
        }

        recordRemoval(menuRemovals, menuId, entryId);
    };

    /**
     * Returns `{entries, removed}` for `menuId` — `entries` are the RAW entries registered via
     * `registerMenuEntry()` (registration order, not merged with any caller's built-ins and not
     * sorted — that is `DropdownMenu`'s own resolution job), `removed` is the list of ids
     * `removeMenuEntry()` recorded. Both are plain arrays read from the reactive `menuEntries`/
     * `menuRemovals` stores, so a computed reading this (directly, or through `DropdownMenu`)
     * re-evaluates on every future registration/removal for this `menuId`, including the very
     * first one — same reactivity guarantee as `getSlotComponents()`.
     */
    var getMenuEntries = function (menuId) {
        var entries = menuEntries[menuId] || [];
        var removed = menuRemovals[menuId] || [];

        // Reading the registry generation: a component registered later brings its categories
        void componentsGeneration.count;

        return {
            // An entry waits for its translations (`i18nCategories`, and its component's)
            entries: entries.filter(function (entry) {
                return translationsReady(entry.i18nCategories) && translationsReady(componentCategories(entry.component));
            }).map(function (entry) {
                return {
                    id: entry.id,
                    label: entry.label,
                    icon: entry.icon,
                    sortOrder: entry.sortOrder,
                    condition: entry.condition,
                    onClick: entry.onClick,
                    component: entry.component,
                };
            }),
            removed: removed.slice(),
        };
    };

    /**
     * TEST-ONLY seam: wipes every `registerMenuEntry()`/`removeMenuEntry()` registration for
     * every `menuId`, restoring the registry to its pristine, nothing-ever-registered state.
     * Removals are otherwise permanent by design (see `removeMenuEntry()`'s own docblock) —
     * fine for production, where a `menuId` is never reused across unrelated lifetimes, but a
     * problem for a test suite that reuses a PRODUCTION `menuId` across many `it()`s (e.g.
     * `comment.controls`, shared with `CommentControls.vue`'s own built-in Edit/Delete
     * entries — see `commentSection.test.js`). Without this, such a suite has to rely on
     * registration/removal ORDER across tests (a later removal call permanently suppressing an
     * earlier test's entry) instead of each test starting clean. Not part of the public
     * `module.export()` surface below on purpose — call only from a test's `beforeEach`/
     * `afterEach`, never from application code.
     */
    var resetMenuRegistry = function () {
        Object.keys(menuEntries).forEach(function (menuId) {
            delete menuEntries[menuId];
        });
        Object.keys(menuRemovals).forEach(function (menuId) {
            delete menuRemovals[menuId];
        });
    };

    /**
     * Registers `componentName` (by its registered NAME, like `registerSlotComponent()`) as the
     * control of the filter type `type`: `FilterBar` renders every filter definition of that
     * type with it. See docs/develop/ui-js-vuejs-extensions.md, "Filter types".
     *
     * - The component gets the props `filter` (the definition), `modelValue` (the filter's
     *   current value) and `inputId` (the id its focusable control should carry), and emits
     *   `update:modelValue` with the new value — the bar keeps debounce, URL sync, "clear all"
     *   and the active count.
     * - Type names of modules follow `<module>.<name>` (e.g. `tasks.status`); the core types
     *   (`text`, `select`, `picker`, `tags`, `checkbox`) are built into the bar and cannot be registered.
     * - Registration order is unconstrained, as for slot components: neither the component
     *   nor a bar using the type need to exist yet — the bar picks the type up reactively.
     * - The first registration of a type wins: registering the same pair again is a debug-level
     *   no-op (artifact scripts re-execute), another component for a taken type an error.
     */
    var registerFilterType = function (type, componentName) {
        if (typeof type !== 'string' || !type) {
            log.error('Invalid filter type "' + type + '" — must be a non-empty string');
            return;
        }

        if (CORE_FILTER_TYPES.indexOf(type) !== -1) {
            log.error('Filter type "' + type + '" is a core type of FilterBar and cannot be registered');
            return;
        }

        if (!NAME_PATTERN.test(componentName) || toTagName(componentName).indexOf('-') === -1) {
            log.error('Invalid Vue component name "' + componentName + '" for filter type "' + type + '" — PascalCase producing a dashed tag name required (see register())');
            return;
        }

        if (filterTypes[type]) {
            if (filterTypes[type] === componentName) {
                log.debug('Component "' + componentName + '" is already registered for filter type "' + type + '" — skipping duplicate registration');
            } else {
                log.error('Filter type "' + type + '" is already registered to "' + filterTypes[type] + '" — "' + componentName + '" is ignored');
            }
            return;
        }

        filterTypes[type] = componentName;
    };

    /**
     * The component name registered for the filter type `type` (see `registerFilterType()`),
     * or `null`. Reactive like `getSlotComponents()`: a render that asked for a type not
     * registered yet re-runs once it is. Whether the component itself is registered yet is
     * `isRegistered()`'s business.
     */
    var getFilterType = function (type) {
        return filterTypes[type] || null;
    };

    /**
     * Registers the picker source `name`: `factory({ itemKey, params })` returns a source
     * `{ search(term) → Promise<item[]> }` (see docs/develop/ui-js-vuejs-picker.md, "Sources").
     * A `<select data-picker-source="<name>">` and `<PickerInput source="<name>">` use it.
     * The first registration wins: the same factory again is a debug-level no-op (artifact
     * scripts re-execute), another one for a taken name an error.
     *
     * @since 1.20
     */
    var registerPickerSource = function (name, factory) {
        if (typeof name !== 'string' || !name || typeof factory !== 'function') {
            log.error('Invalid picker source "' + name + '" — a non-empty name and a factory function are required');
            return;
        }

        if (pickerSources[name]) {
            if (pickerSources[name] === factory) {
                log.debug('Picker source "' + name + '" is already registered — skipping duplicate registration');
            } else {
                log.error('Picker source "' + name + '" is already registered — the new factory is ignored');
            }
            return;
        }

        pickerSources[name] = factory;
    };

    /**
     * The factory registered for the picker source `name`, or `null`.
     *
     * @since 1.20
     */
    var getPickerSource = function (name) {
        return pickerSources[name] || null;
    };

    /**
     * Registers the registered component `componentName` as renderer of the picker image type
     * `type`; `toProps(image, size)` maps an image description to the component's props
     * (default: the description plus `size`). The types `icon`, `color` and `url` are built
     * into PickerImage and cannot be registered. First registration wins, as for sources.
     *
     * @since 1.20
     */
    var registerPickerImage = function (type, componentName, toProps) {
        if (typeof type !== 'string' || !type || CORE_PICKER_IMAGES.indexOf(type) !== -1) {
            log.error('Invalid picker image type "' + type + '" — a non-empty name other than ' + CORE_PICKER_IMAGES.join(', ') + ' is required');
            return;
        }

        if (!NAME_PATTERN.test(componentName) || toTagName(componentName).indexOf('-') === -1) {
            log.error('Invalid Vue component name "' + componentName + '" for picker image type "' + type + '" — PascalCase producing a dashed tag name required (see register())');
            return;
        }

        if (pickerImages[type]) {
            if (pickerImages[type].component === componentName) {
                log.debug('Picker image type "' + type + '" is already registered — skipping duplicate registration');
            } else {
                log.error('Picker image type "' + type + '" is already registered to "' + pickerImages[type].component + '" — "' + componentName + '" is ignored');
            }
            return;
        }

        pickerImages[type] = {
            component: componentName,
            toProps: typeof toProps === 'function' ? toProps : function (image, size) {
                return $.extend({}, image, { size: size });
            },
        };
    };

    /**
     * `{ component, toProps }` registered for the picker image type `type`, or `null`.
     * Reactive like getFilterType().
     *
     * @since 1.20
     */
    var getPickerImage = function (type) {
        return pickerImages[type] || null;
    };

    /**
     * Registers an upload handler: a module uploads the files it accepts itself (e.g. video streamed to a
     * media service) instead of `POST /api/v2/file`, in the Vue upload paths (`vue/upload/uploadHandlers.js`).
     * `handler.accepts(file)` tells whether it takes a browser `File`, `handler.upload(file, {onProgress,
     * signal, target})` uploads it and resolves with the API's file shape. The first registered handler that
     * accepts a file takes it; an id registered again replaces its handler.
     *
     * PROVISIONAL: an interim hook, not part of the documented API. It is to be replaced by a future core
     * approach for files whose content lives in another system; do not build on it beyond that interim use.
     * The legacy `file.Upload` (post form) does not consult the handlers.
     *
     * @since 1.20
     */
    var registerUploadHandler = function (id, handler) {
        if (typeof id !== 'string' || !id || !handler
            || typeof handler.accepts !== 'function' || typeof handler.upload !== 'function') {
            log.error('Invalid upload handler "' + id + '" — a non-empty id and the functions accepts() and upload() are required');
            return;
        }

        uploadHandlers[id] = handler;
    };

    /**
     * The registered upload handlers, in the order of their registration.
     *
     * PROVISIONAL: see registerUploadHandler(); not part of the documented API.
     *
     * @since 1.20
     */
    var getUploadHandlers = function () {
        return Object.keys(uploadHandlers).map(function (id) {
            return uploadHandlers[id];
        });
    };

    var componentFor = function (element) {
        var name = element.getAttribute('data-vue-component') || tagNames[element.tagName.toLowerCase()];
        return { name: name, component: name ? components[name] : null };
    };

    var coerce = function (value, declaration) {
        var type = (declaration && declaration.type !== undefined) ? declaration.type : declaration;
        var types = Array.isArray(type) ? type : [type];

        if (types.indexOf(Boolean) !== -1) {
            return value !== 'false' && value !== '0';
        }

        if (types.indexOf(Number) !== -1 && value !== '') {
            return Number(value);
        }

        return value;
    };

    var parseProps = function (element, component) {
        var props = {};
        var jsonAttribute = element.hasAttribute('data-vue-component') ? 'data-props' : 'props';
        var json = element.getAttribute(jsonAttribute);

        if (json) {
            try {
                $.extend(props, JSON.parse(json));
            } catch (e) {
                log.error('Invalid JSON in "' + jsonAttribute + '" attribute of Vue mount point', e);
            }
        }

        var declarations = component.props || {};
        $.each(element.attributes, function (index, attribute) {
            var name = attribute.name;
            if (name === 'props' || name === 'class' || name === 'style' || name === 'id' || name.indexOf('data-') === 0) {
                return;
            }
            var propName = name.replace(/-([a-z])/g, function (match, character) {
                return character.toUpperCase();
            });
            var declaredType = Object.prototype.hasOwnProperty.call(declarations, propName)
                ? declarations[propName]
                : undefined;
            props[propName] = coerce(attribute.value, declaredType);
        });

        return props;
    };

    var mountElement = function (element) {
        if (apps.has(element)) {
            var current = apps.get(element);
            if (isMountedApp(current)) {
                return Promise.resolve(current);
            }
            // Reserved (mount in flight) but not yet a real app: return the
            // in-flight promise so concurrent callers share one mount instead
            // of one resolving null (see `pending` below).
            return pending.get(element) || Promise.resolve(null);
        }

        var resolved = componentFor(element);
        if (!resolved.component) {
            var label = resolved.name || element.tagName.toLowerCase();
            log.warn('No registered Vue component for mount point "' + label + '"');
            return Promise.resolve(null);
        }

        // Unique identity for this reservation (rather than a bare `null`), so
        // a stale continuation (see below) can tell whether it was superseded
        // by a newer mountElement() call on the same element, not just cancelled.
        var token = {};
        apps.set(element, token); // reserve against double mounting while preloading

        var categories = resolved.component.i18nCategories || [];
        var preload;
        try {
            preload = categories.length ? i18n.preload(categories) : Promise.resolve();
        } catch (e) {
            preload = Promise.reject(e);
        }
        preload = preload.catch(function () {
            log.warn('Translation preload failed for Vue component "' + resolved.name + '"');
        });

        var promise = preload.then(function () {
            // The reservation was superseded while we were awaiting preload:
            // either cancelled (unmountElement()/unload() ran on this element,
            // e.g. a pjax navigation away) or replaced by a newer
            // mountElement() call on the same element that reserved its own
            // token. Bail out — draining `pending` only when it is still ours:
            // on plain cancellation (no remount) it is, and must be cleared or
            // the entry leaks forever; on supersede it already holds the newer
            // mount's promise, so the guard below leaves it untouched.
            if (apps.get(element) !== token) {
                if (pending.get(element) === promise) {
                    pending.delete(element);
                }
                return null;
            }

            if (typeof Vue === 'undefined') {
                log.error('Vue runtime is not loaded — is the VueAsset bundle registered?');
                apps.delete(element);
                if (pending.get(element) === promise) {
                    pending.delete(element);
                }
                return null;
            }

            var app = Vue.createApp(resolved.component, parseProps(element, resolved.component));

            // All registry components are globally available in every island,
            // enabling cross-module nesting without imports.
            $.each(components, function (name, component) {
                app.component(name, component);
            });

            // Hands a Vue-rendered subtree to the legacy ui.additions enhancer
            // pipeline (richtext output, gallery previews, tooltips, widget
            // auto-init via [data-ui-init], ...) — the same interop every
            // server-rendered fragment gets on pjax nav, modal open and stream
            // reloads. Applied on both `mounted` and `updated`:
            //  - Re-applying is safe for the additions that matter here: widget
            //    instantiation is cached per node (Component._getInstance() in
            //    humhub.action.js returns the existing instance instead of
            //    re-creating it). Bootstrap tooltips are unaffected either
            //    way: they are not part of the applyTo() pipeline but created
            //    lazily by a document-level mouseover listener in
            //    humhub.ui.additions.js, guarded by Tooltip.getInstance().
            //  - Re-applying on `updated` is also what makes genuinely changed
            //    content (e.g. an edited comment's re-rendered richtext output)
            //    pick the enhancers up again — that is the whole point of the
            //    hook, not just a safety margin.
            //  - showMore (humhub.ui.showMore.js) used to stack a duplicate,
            //    un-namespaced click handler on every re-apply to the same
            //    "Read more" button; fixed there (namespaced + unbound before
            //    rebound) to be re-apply-safe like the additions above,
            //    since comment entries are exactly the kind of Vue-rendered,
            //    repeatedly-`updated` content this hook targets.
            //  - A couple of additions (select2, highlightCode) are still not
            //    demonstrably idempotent on repeat calls, but aren't expected
            //    on island-rendered content, and already carry the same
            //    repeat-apply exposure today wherever legacy code reloads DOM
            //    via ui.additions (e.g. Widget.prototype.replace()).
            //  - With a value (`v-additions="file"`), an update applies them
            //    again only when the value changed: for content that renders
            //    often without new markup, e.g. a file row on each upload
            //    progress tick.
            app.directive('additions', {
                mounted: function (el) { additions.applyTo($(el)); },
                updated: function (el, binding) {
                    if (binding.value === undefined || binding.value !== binding.oldValue) {
                        additions.applyTo($(el));
                    }
                },
            });

            app.config.errorHandler = function (err, instance, info) {
                log.error('Vue component error in "' + resolved.name + '" (' + info + ')', err);
            };

            app.mount(element);
            apps.set(element, app);
            if (pending.get(element) === promise) {
                pending.delete(element);
            }
            return app;
        }).catch(function (e) {
            apps.delete(element);
            if (pending.get(element) === promise) {
                pending.delete(element);
            }
            log.error(e, true);
            return null;
        });

        pending.set(element, promise);
        return promise;
    };

    var unmountElement = function (element) {
        var app = apps.get(element);
        apps.delete(element); // also drops a still-in-flight reservation (cancellation)
        if (isMountedApp(app)) {
            app.unmount();
        }
    };

    var getApp = function (element) {
        var app = apps.get(element);
        return isMountedApp(app) ? app : null;
    };

    // Named getConfig (not `config`) so it cannot collide with module.config
    // itself once exported below — module.export() does $.extend(instance,
    // exports), and module IS the instance the core already set .config on
    // (createModule(): instance.config = require('config').module(instance),
    // consumed e.g. by instance.text() via instance.config['text']). An
    // export literally named `config` would silently clobber that property
    // for every consumer of this module.
    var getConfig = function (moduleId) {
        return humhub.config.module(moduleId);
    };

    /**
     * A store of per-item states that the components showing the items load in batches — the
     * viewer's state of each user or space on a card (the user module's `userStates.js`, the
     * space module's `spaceStates.js`), say. Reactive: a component reading `get(id)` follows it.
     *
     * - `load(id)`: a component shows the item. The ids asked for in the same tick go out in one
     *   `fetch(ids)` call (at most `maxIds` per call); an id that is loaded, queued or in flight
     *   is not asked for again.
     * - `release(id)`: the component stops showing it. Once no component holds the id, its state
     *   is forgotten (a later `load()` asks again) and an answer still in flight for it is dropped.
     * - `get(id)`: the state — `undefined` while it loads, `null` where there is none (missing
     *   from the answer, or the request failed).
     * - `merge(id, patch)`: a change made on the page, merged into a loaded state (shallow).
     * - `refresh(id)`: asks again for a held id (a change that touches more than a patch can). A
     *   failed refresh, or one whose answer lacks the id, keeps the state there is; of overlapping
     *   requests for an id only the latest answer counts.
     * - Ids are compared as strings (`String(id)`); `fetch` gets them as strings.
     * - `reset()`: forgets everything (tests).
     *
     * @param {{fetch: function(Array): Promise<Object>, maxIds?: number}} options `fetch` answers
     *        `{ [id]: state }` for the ids it is given
     * @since 1.20
     */
    var createStateStore = function (options) {
        var maxIds = options.maxIds || 100;
        // Keyed by `String(id)`: the ids of the page (numbers) and of an answer (object keys)
        var states = Vue.reactive({});
        var queue = new Set();
        // id => the number of the latest request asking for it
        var pending = new Map();
        // id => number of components holding it
        var holders = new Map();
        var scheduled = false;
        var requestCount = 0;

        var request = function (ids) {
            var number = ++requestCount;
            ids.forEach(function (id) {
                pending.set(id, number);
            });
            var settle = function (results) {
                ids.forEach(function (id) {
                    // An answer overtaken by a later request for the id is not the latest state
                    if (pending.get(id) !== number) {
                        return;
                    }
                    pending.delete(id);
                    if (!holders.has(id)) {
                        return;
                    }
                    if (results && results[id] !== undefined) {
                        states[id] = results[id];
                    } else if (!(id in states)) {
                        // Only a first load ends without a state; a failed refresh keeps the one there is
                        states[id] = null;
                    }
                });
            };
            return Promise.resolve()
                .then(function () {
                    return options.fetch(ids);
                })
                .then(settle, function (error) {
                    log.error(error);
                    settle(null);
                });
        };

        var flush = function () {
            scheduled = false;
            var ids = Array.from(queue);
            queue.clear();
            for (var offset = 0; offset < ids.length; offset += maxIds) {
                request(ids.slice(offset, offset + maxIds));
            }
        };

        return {
            load: function (id) {
                var key = String(id);
                holders.set(key, (holders.get(key) || 0) + 1);
                if (key in states || queue.has(key) || pending.has(key)) {
                    return;
                }
                queue.add(key);
                if (!scheduled) {
                    scheduled = true;
                    Promise.resolve().then(flush);
                }
            },
            release: function (id) {
                var key = String(id);
                var count = (holders.get(key) || 0) - 1;
                if (count > 0) {
                    holders.set(key, count);
                    return;
                }
                holders.delete(key);
                queue.delete(key);
                // An answer still in flight is dropped; a later load() asks again
                pending.delete(key);
                delete states[key];
            },
            get: function (id) {
                return states[String(id)];
            },
            merge: function (id, patch) {
                var key = String(id);
                if (states[key]) {
                    states[key] = Object.assign({}, states[key], patch);
                }
            },
            refresh: function (id) {
                var key = String(id);
                return holders.has(key) ? request([key]) : Promise.resolve();
            },
            reset: function () {
                Object.keys(states).forEach(function (id) {
                    delete states[id];
                });
                queue.clear();
                pending.clear();
                holders.clear();
            },
        };
    };

    module.init = function () {
        // Owns ALL island cleanup: unmount islands whose root left the DOM —
        // the pjax navigation swapping #layout-content's content wholesale, a
        // closed modal, a deleted stream entry — to release watchers and
        // listeners. Sweeping `apps` also cancels still-in-flight mount
        // reservations whose element was removed while their i18n preload was
        // pending (see mountElement()'s stale-continuation guard).
        //
        // Deliberately no `module.unload` counterpart: the module-lifecycle
        // unload signal fires when a pjax navigation STARTS (see
        // humhub.client.pjax.js — since the send-time fix there, at least only
        // for navigations that actually dispatch a request), which is always
        // BEFORE the response arrives and the DOM swap happens — and the swap
        // may never happen at all (aborted/superseded request). An eager
        // unmount sweep on that signal blanked every island on the CURRENT,
        // still-visible page; a canceled acknowledgeForm confirm used to leave
        // the page permanently dead that way (islands unmounted, nothing ever
        // re-mounts them because pjax:success never fires). Unmounting must
        // track the islands' ACTUAL removal from the document, which is
        // exactly what this observer does.
        var observer = new MutationObserver(function (mutations) {
            for (var i = 0; i < mutations.length; i++) {
                if (mutations[i].removedNodes.length) {
                    apps.forEach(function (app, element) {
                        if (!element.isConnected) {
                            unmountElement(element);
                        }
                    });
                    return;
                }
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });
    };

    // `log` is exported for callers that want the same pre-ready-safe wrapper
    // this module uses internally. The core replaces `module.log` with the
    // real logger at the ready sweep (see the top-of-file comment on `log`
    // above) — this wrapper only matters in the window before that happens.

    // ui.modal is registered AFTER this module within CoreApiAsset
    // (humhub.vue.js runs before humhub.ui.modal.js — see
    // CoreApiAsset::$js), so a module-scope `require('ui.modal')` captured
    // here at definition time would only ever see an empty placeholder.
    // Resolve it lazily, fresh on every call — the same call-site pattern
    // humhub.action.js itself uses (`require('ui.modal').confirm(...)`
    // inline in its click handlers) — since by the time a component
    // actually invokes confirm()/load(), the page has long finished loading
    // and ui.modal is fully registered.
    var modal = {
        confirm: function (options) {
            // ConfirmModal.prototype.open() is already Promise-based when
            // given a plain options object (as opposed to a DOM event): it
            // resolves(true) on confirm and resolves(false) on cancel/close,
            // and never rejects — no promisification needed.
            return require('ui.modal').confirm(options);
        },
        load: function (url) {
            // module.global is the singleton Modal bound to #globalModal
            // (see ui.modal.js init()); its .load() shows the loading state,
            // fetches the url and swaps in the response — the same path the
            // delegated a[data-bs-target="#globalModal"] click handler uses.
            return require('ui.modal').global.load(url);
        },
    };

    // The oembed module (humhub.oembed.js) is resolved lazily for the same reason: it is
    // registered by a later bundle. Only `load()` is exposed - what `RichTextOutput.vue` needs
    // to fetch the previews of a message before the richtext display widget renders it.
    var oembed = {
        load: function (urls, options) {
            return require('oembed').load(urls, options);
        },
    };

    // Thin passthrough to the core `event` bus (a jQuery-backed pub/sub, see
    // humhub.core.js) so islands can subscribe to legacy events — e.g. live
    // update notifications — without importing jQuery directly. Components
    // MUST unsubscribe their own handler in `unmounted()`: this bus lives
    // for the page lifetime, not the component's.
    var events = {
        on: function (type, handler) { event.on(type, handler); },
        off: function (type, handler) { event.off(type, handler); },
        trigger: function (type, data) { event.trigger(type, data); },
    };

    // The page title as the platform itself tracks it: `ui.view`'s per-page state, set by the
    // `setState()` snippet every page render emits and therefore correct after a pjax
    // navigation too - unlike `document.title`, which a consumer may have decorated (the
    // notification island prefixes it with the unread count). Resolved lazily for the same
    // reason as `ui.modal` above (asset order).
    var pageTitle = function () {
        return require('ui.view').getTitle();
    };

    // --- Status messages --------------------------------------------------
    // The user-feedback bar is a Vue island (StatusBar.vue in the core component
    // set), but its callers are legacy: `humhub.ui.status` (18 modules use its
    // exported API) and the inline `humhub.modules.ui.status.<type>(...)` snippet
    // humhub\components\View::endBody() registers at POS_END for a session flash
    // message. Both can fire BEFORE the core Vue artifact has run and mounted the
    // island, so a message needs somewhere to wait — this queue is that place,
    // and it replaces the `module.initState` hand-off the legacy module used to do
    // internally. StatusBar.vue registers itself as the handler on mount and
    // deregisters on unmount (a page without the island — e.g. the installer
    // layout, which renders no LayoutAddons — therefore just accumulates messages
    // that are never shown, exactly as the legacy module behaved without its
    // markup present).

    var statusHandler = null;
    var statusQueue = [];

    var status = function (level, message, details, closeAfter) {
        var entry = { level: level, message: message, details: details, closeAfter: closeAfter };

        if (statusHandler) {
            statusHandler(entry);
        } else {
            statusQueue.push(entry);
        }
    };

    var setStatusHandler = function (handler) {
        statusHandler = handler || null;

        if (statusHandler && statusQueue.length) {
            // Swap the queue out before draining: a handler that itself triggers a
            // status message (an error while rendering one, say) must not mutate the
            // array being iterated.
            var queued = statusQueue;
            statusQueue = [];
            queued.forEach(function (entry) {
                statusHandler(entry);
            });
        }
    };

    // A message for screen readers only, no toast (WCAG 4.1.3): `humhub.ui.status`'s announce(), resolved
    // per call like `ui.modal` above
    var announce = function (message) {
        var uiStatus = require('ui.status');

        if (uiStatus && uiStatus.announce) {
            uiStatus.announce(message);
        }
    };

    // The ratio of `$min-contrast-ratio`'s default. A theme's own ratio does not reach the islands
    var MIN_CONTRAST_RATIO = 4.5;

    /**
     * The text colour readable on a colour picked at runtime, e.g. a space's (WCAG 1.4.3): white where white reaches
     * 4.5:1 on it, else black, which then always does. As `ScssHelper::getColorContrast()`.
     *
     * @param {string|null} color `#rrggbb`, `#rgb` or `rgb()`/`rgba()`
     * @returns {string|null} `#FFFFFF` or `#000000`, `null` for anything else
     * @since 1.20
     */
    var colorContrast = function (color) {
        var value = String(color || '').trim();
        var hex = value.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
        var rgb = value.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)/);
        var channels;

        if (hex) {
            var digits = hex[1].length === 3 ? hex[1].replace(/(.)/g, '$1$1') : hex[1];
            channels = [0, 2, 4].map(function (index) {
                return parseInt(digits.substr(index, 2), 16);
            });
        } else if (rgb) {
            channels = [rgb[1], rgb[2], rgb[3]].map(Number);
        } else {
            return null;
        }

        // As `ScssHelper::getRelativeLuminance()`
        var luminance = [0.2126, 0.7152, 0.0722].reduce(function (sum, weight, index) {
            var channel = channels[index] / 255;
            return sum + weight * (channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4));
        }, 0);

        return (1.05 / (luminance + 0.05)) >= MIN_CONTRAST_RATIO ? '#FFFFFF' : '#000000';
    };

    // --- HTTP API helpers -------------------------------------------------
    // The islands are fed by the platform's HTTP API (/api/v2, see
    // docs/develop/concept-api.md) — these helpers cover what the route-based
    // `url()`/`client` bridge can't: pattern URLs and PATCH/DELETE verbs.

    // apiUrl('comment/content/5/window', {limit: 4})
    //   → '<baseUrl>/api/v2/comment/content/5/window?limit=4'
    // The base comes from CoreJsConfig (client.apiUrl); the root-relative
    // fallback keeps a stray early island functional on standard installs.
    var apiUrl = function (path, params) {
        var base = humhub.config.get('client', 'apiUrl') || '/api/v2/';
        var result = base.replace(/\/+$/, '') + '/' + String(path).replace(/^\/+/, '');
        if (params) {
            var query = $.param(params);
            if (query) {
                result += (result.indexOf('?') !== -1 ? '&' : '?') + query;
            }
        }
        return result;
    };

    // The verb set the API needs. patch()/put()/del() mirror the core client's
    // own post() (same cfg contract, same Response resolution); the core
    // client module only ships get/post since the legacy routes never used
    // other verbs. Yii's CSRF ajaxPrefilter applies to every method, so
    // session-authenticated PATCH/PUT/DELETE carry the X-CSRF-Token header too.
    // The core endpoints update records with PATCH (partial) and set the
    // caller's relationships (like, membership, friendship) with PUT.
    var restClient = {
        // apply() keeps the caller's arity intact (a plain passthrough would
        // append explicit `undefined` cfg/event arguments).
        get: function () { return client.get.apply(client, arguments); },
        post: function () { return client.post.apply(client, arguments); },
        patch: function (url, cfg) {
            cfg = cfg || {};
            cfg.type = cfg.method = 'PATCH';
            return client.ajax(url, cfg);
        },
        put: function (url, cfg) {
            cfg = cfg || {};
            cfg.type = cfg.method = 'PUT';
            return client.ajax(url, cfg);
        },
        del: function (url, cfg) {
            cfg = cfg || {};
            cfg.type = cfg.method = 'DELETE';
            return client.ajax(url, cfg);
        },
    };

    module.export({
        register: register,
        isRegistered: isRegistered,
        registerSlotComponent: registerSlotComponent,
        removeSlotComponent: removeSlotComponent,
        getSlotComponents: getSlotComponents,
        registerMenuEntry: registerMenuEntry,
        removeMenuEntry: removeMenuEntry,
        getMenuEntries: getMenuEntries,
        registerFilterType: registerFilterType,
        getFilterType: getFilterType,
        registerPickerSource: registerPickerSource,
        getPickerSource: getPickerSource,
        registerPickerImage: registerPickerImage,
        getPickerImage: getPickerImage,
        // PROVISIONAL — see their own docblocks above. An interim hook for 1.20, not part of
        // the documented API surface (the docs deliberately do not mention it); to be replaced
        // by a future core approach for files whose content lives in another system.
        registerUploadHandler: registerUploadHandler,
        getUploadHandlers: getUploadHandlers,
        // TEST-ONLY — see its own docblock above. Exported so test files can reach it the
        // same way they reach every other registry function, not because it belongs to the
        // documented public API surface (docs/develop/ui-js-vuejs-extensions.md's "Menu
        // entries" section deliberately does not mention it).
        resetMenuRegistry: resetMenuRegistry,
        resetSlotRegistry: resetSlotRegistry,
        mountElement: mountElement,
        unmountElement: unmountElement,
        getApp: getApp,
        client: restClient,
        i18n: i18n,
        log: log,
        getConfig: getConfig,
        createStateStore: createStateStore,
        url: function (route, params) {
            return urlModule.to(route, params);
        },
        apiUrl: apiUrl,
        modal: modal,
        oembed: oembed,
        events: events,
        status: status,
        setStatusHandler: setStatusHandler,
        announce: announce,
        colorContrast: colorContrast,
        pageTitle: pageTitle,
    });
});
