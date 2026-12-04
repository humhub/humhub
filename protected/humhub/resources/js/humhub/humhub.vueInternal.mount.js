/**
 * Mounting part of the `vue` module (`@humhub/vue`): component registry, mounter and
 * lifecycle management of the islands.
 *
 * Components are registered platform-wide by PascalCase name and mounted as
 * independent Vue apps ("islands") on their kebab-case tag or on
 * [data-vue-component] mount points. Mounting is driven by ui.additions, so
 * islands inherit every code path that applies additions today: initial page
 * load, pjax navigation, modals, stream loading and widget reloads.
 *
 * Internal: the public API is the export list of humhub.vue.js.
 *
 * See docs/develop/ui-js-vuejs.md
 */
humhub.module('vueInternal.mount', function (module, require, $) {
    var additions = require('ui.additions');
    var i18n = require('i18n');
    var log = require('vueInternal.platform').createLog(module);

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
    // dependency, the same trick the reactive stores of humhub.vueInternal.registry.js
    // use. See ExtensionSlot.vue's "components registry itself is NOT reactive" docblock
    // note for the full picture.
    var componentsGeneration = Vue.reactive({ count: 0 });

    // A reservation token (see mountElement) is a plain {} — only a real
    // mounted Vue app instance has an `unmount` function. Used everywhere an
    // `apps` entry needs to be treated as "not actually mounted yet".
    var isMountedApp = function (value) {
        return !!value && typeof value.unmount === 'function';
    };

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
     * The definition of the registered component `name`, or `undefined`. Not reactive: a caller
     * that must follow later registrations calls `trackComponents()` as well.
     */
    var getComponent = function (name) {
        return name ? components[name] : undefined;
    };

    /**
     * Read for dependency tracking only (see componentsGeneration's declaration comment): a
     * computed calling it re-evaluates once another component registers.
     */
    var trackComponents = function () {
        void componentsGeneration.count;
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

    module.export({
        NAME_PATTERN: NAME_PATTERN,
        toTagName: toTagName,
        register: register,
        isRegistered: isRegistered,
        getComponent: getComponent,
        trackComponents: trackComponents,
        mountElement: mountElement,
        unmountElement: unmountElement,
        getApp: getApp,
    });
});
