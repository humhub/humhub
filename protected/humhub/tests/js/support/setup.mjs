/**
 * Vitest global setup: emulates the browser environment the Vue runtime (protected/humhub/vue/runtime/) runs in —
 * the humhub.module() registration API, the legacy modules it requires, and the jQuery/Vue globals — and loads the
 * runtime, which registers `humhub.modules.vue`.
 */
import { afterAll } from 'vitest';
import jQuery from 'jquery';
import * as Vue from 'vue';
import { config } from '@vue/test-utils';
import PickerFilterControl from '../../../vue/PickerFilterControl.vue';
import EntityCard from '../../../vue/EntityCard.vue';
import EntityCardSkeleton from '../../../vue/EntityCardSkeleton.vue';

globalThis.Vue = Vue;
globalThis.jQuery = jQuery;
globalThis.$ = jQuery;

// The core components that module components render by name (resolved through the global registry
// in production, where CoreVueAsset registers them) - `global.components` stands in for that
// registry in every test, so a module's component mounts on its own as it does on a page.
config.global.components = { ...config.global.components, PickerFilterControl, EntityCard, EntityCardSkeleton };

const logCalls = { error: [], warn: [], info: [], debug: [] };
const makeLog = () => ({
    error: (...args) => logCalls.error.push(args),
    warn: (...args) => logCalls.warn.push(args),
    info: (...args) => logCalls.info.push(args),
    debug: (...args) => logCalls.debug.push(args),
});

const additions = {
    _registered: new Map(), // id -> { selector, handler }
    // Core behavior after page init: a newly registered addition is applied to
    // the current document immediately — gated on `humhub.initialized`, like
    // humhub.ui.additions.js gates its own initial-registration branch.
    // `module.log` timing matches the core too: it is only attached after the
    // module function returns, mimicking the ready sweep (see humhub.core.js),
    // so modules under test must not assume module.log exists while their
    // module function is executing (i.e. at register() time) — that ordering
    // is enforced by separate tests.
    // Simplification vs. core: `extend`'s `applyOnInit` re-apply is mirrored
    // unconditionally (real core gates the *first* registration on
    // `humhub.initialized` but not `extend`'s applyOnInit — see
    // humhub.ui.additions.js `extend()`); the runtime itself never passes
    // `applyOnInit` (see its registerMountPoint() doc comment for why: the
    // real implementation has a bug on that path).
    register(id, selector, handler, options) {
        options = options || {};
        const existing = this._registered.get(id);

        if (existing && options.extend) {
            existing.selector += ', ' + selector;
            const previousHandler = existing.handler;
            existing.handler = function (...args) {
                previousHandler.apply(this, args);
                handler.apply(this, args);
            };
            if (options.applyOnInit) {
                const $match = jQuery(existing.selector);
                if ($match.length) {
                    existing.handler.call($match, $match);
                }
            }
            return;
        }

        this._registered.set(id, { selector, handler });
        if (globalThis.humhub.initialized) {
            const $match = jQuery(selector);
            if ($match.length) {
                handler.call($match, $match);
            }
        }
    },
    // Core behavior for injected fragments (pjax, modals, stream entries).
    applyTo($element) {
        this._registered.forEach(({ selector, handler }) => {
            const $match = $element.find(selector).addBack(selector);
            if ($match.length) {
                handler.call($match, $match, $element);
            }
        });
    },
};

// Real minimal pub/sub, mirroring the core `event` module's shape (see
// humhub.core.js) closely enough for bridge tests to drive it: `trigger`
// calls every handler with a stub event-like object first, then `data`
// spread as extra arguments when it is an array, or as a single extra
// argument otherwise — matching jQuery's own .trigger(type, extraParameters)
// semantics that the real bus is built on.
const event = {
    _handlers: new Map(), // type -> Set of handler fns
    on(type, handler) {
        if (!this._handlers.has(type)) {
            this._handlers.set(type, new Set());
        }
        this._handlers.get(type).add(handler);
    },
    off(type, handler) {
        const handlers = this._handlers.get(type);
        if (handlers) {
            handlers.delete(handler);
        }
    },
    one(type, handler) {
        const wrapped = (...args) => {
            this.off(type, wrapped);
            handler(...args);
        };
        this.on(type, wrapped);
    },
    trigger(type, data) {
        const handlers = this._handlers.get(type);
        if (!handlers) {
            return;
        }
        const extra = data === undefined ? [] : (Array.isArray(data) ? data : [data]);
        Array.from(handlers).forEach((handler) => handler({ type }, ...extra));
    },
};

// Mirrors the real ui.modal API surface the `modal` bridge in runtime/bridges.js
// delegates to: ConfirmModal.prototype.open() already resolves a boolean
// (true = confirmed, false = cancelled/closed — it never rejects) when given
// a plain options object, and module.global is the singleton Modal bound to
// #globalModal, exposing its own .load(url).
const modal = {
    confirm: () => Promise.resolve(true),
    global: {
        load: () => Promise.resolve(),
    },
};

// Mirrors the `oembed` module's load() (humhub.oembed.js): resolves preview html by url. Tests
// of RichTextOutput spy on it to observe which urls are requested and to control when the
// previews arrive.
const oembed = {
    load: () => Promise.resolve({}),
};

// Minimal `ui.view` stand-in: the bridge's pageTitle() reads the platform's per-page title
// state from it (see runtime/bridges.js).
const view = {
    title: 'HumHub',
    getTitle() {
        return this.title;
    },
};

// As humhub.ui.status.js: keeps the messages until a handler (the status bar) takes them
const status = {
    queue: [],
    handler: null,
    show(level, message, details, closeAfter) {
        const entry = { level, message, details, closeAfter };
        if (this.handler) {
            this.handler(entry);
        } else {
            this.queue.push(entry);
        }
    },
    setHandler(handler) {
        this.handler = handler || null;
        if (this.handler) {
            const queued = this.queue;
            this.queue = [];
            queued.forEach((entry) => this.handler(entry));
        }
    },
    announce() {},
};

const stubs = {
    additions,
    status,
    view,
    i18n: {
        preload: () => Promise.resolve(),
        // Every category counts as loaded unless a test says otherwise (`notLoaded`)
        notLoaded: new Set(),
        isLoaded(category) {
            return !this.notLoaded.has(category);
        },
        // Mirrors humhub.i18n.t(category, message, params): untranslated source text
        // with the ICU placeholders substituted, so a component building a phrase
        // client-side is testable (see UserImage's alt text).
        t: (category, message, params) => (params
            ? String(message).replace(/\{(\w+)\}/g, (match, key) => (key in params ? params[key] : match))
            : message),
    },
    client: {
        // Stand-in for the real client.Response class (humhub.client.js): only its
        // identity and getLog() matter to consumers under test - `ui.status` flattens
        // a Response into its log representation before handing details to the status
        // island.
        Response: class Response {
            constructor(log) {
                this._log = log || {};
            }

            getLog() {
                return this._log;
            }
        },
        post: () => Promise.resolve({}),
        get: () => Promise.resolve({}),
        // The vue bridge's put()/del() delegate to the core client's ajax()
        // (see runtime/http.js) — this is the seam tests mock for
        // PUT/DELETE expectations (cfg.method carries the verb).
        ajax: () => Promise.resolve({}),
    },
    event,
    modal,
    oembed,
    logCalls,
};

globalThis.humhubStubs = stubs;

const moduleConfigs = {}; // id -> shared config object, so tests can mutate e.g. humhub.modules.vue.config

const legacyStubs = {
    'ui.additions': stubs.additions,
    'ui.modal': stubs.modal,
    'ui.view': stubs.view,
    oembed: stubs.oembed,
    i18n: stubs.i18n,
    client: stubs.client,
    event: stubs.event,
};

// Used unless a test registers the real module
const fallbackStubs = {
    'ui.status': stubs.status,
    log: { module: () => makeLog() },
};

globalThis.humhub = {
    modules: {},
    require: (name) => legacyStubs[name] || globalThis.humhub.modules[name] || fallbackStubs[name] || {},
    initialized: true,
    config: {
        module: (id) => (moduleConfigs[id] = moduleConfigs[id] || {}),
        get: () => null,
        is: () => false,
    },
    module(id, moduleFunction) {
        const instance = {
            id,
            config: globalThis.humhub.config.module(id),
            // As humhub.core.js: the module's translated texts from its config
            text(key) {
                return (instance.config.text || {})[key];
            },
            export(exports) {
                Object.assign(instance, exports);
            },
        };
        moduleFunction(instance, globalThis.humhub.require, jQuery);
        instance.log = makeLog();
        globalThis.humhub.modules[id] = instance;
        if (typeof instance.init === 'function') {
            instance.init(false);
        }
    },
};

// The runtime: registers `humhub.modules.vue`
await import('../../../vue/runtime/index.js');

// The islands a test file leaves in the document unmount while it is still there: on its teardown they would unmount
// once `window` is gone
afterAll(async () => {
    document.body.replaceChildren();
    await new Promise((resolve) => {
        setTimeout(resolve, 0);
    });
});
