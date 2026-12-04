/**
 * Extension registries of the `vue` module (`@humhub/vue`): slot components, menu entries,
 * filter types, picker sources and picker images.
 *
 * Internal: the public API is the export list of humhub.vue.js. The getters and the
 * TEST-ONLY resets are not part of it: the core components read the getters through
 * protected/humhub/vue/registry/index.js.
 *
 * See docs/develop/ui-js-vuejs-extensions.md
 */
humhub.module('vueInternal.registry', function (module, require, $) {
    var i18n = require('i18n');
    var mount = require('vueInternal.mount');
    var log = require('vueInternal.platform').createLog(module);

    var NAME_PATTERN = mount.NAME_PATTERN;
    var toTagName = mount.toTagName;

    // slotName -> [{id, component, sortOrder, order}] in registration order (see
    // registerSlotComponent()). A genuine Vue.reactive() store (not just a generation counter
    // like the component registry's, see humhub.vueInternal.mount.js): ExtensionSlot.vue reads
    // getSlotComponents() from inside a computed(), and this needs to re-evaluate not only
    // when an existing slot gains/loses entries but also the very first time a brand new slot
    // name is ever registered — plain-object property adds are exactly what Vue 3's reactive()
    // proxy tracks (unlike Vue 2).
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
        var component = mount.getComponent(name);
        return component ? component.i18nCategories : undefined;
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
     *   and why artifact scripts legitimately re-executing (see `register()` in humhub.vueInternal.mount.js) stay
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

        if (!mount.getComponent(componentName)) {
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
        mount.trackComponents();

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
     *    (`() => i18n.t('MyModule.base', …)`): the entry shows once they are loaded.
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
        mount.trackComponents();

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
     * earlier test's entry) instead of each test starting clean. Not part of the `@humhub/vue`
     * export list (humhub.vue.js) on purpose — call only from a test's `beforeEach`/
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

    module.export({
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
        // TEST-ONLY — see their own docblocks above.
        resetMenuRegistry: resetMenuRegistry,
        resetSlotRegistry: resetSlotRegistry,
    });
});
