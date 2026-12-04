/**
 * Platform helpers of the `vue` module (`@humhub/vue`): configuration, page title, status
 * messages, colour contrast, the bridges to the legacy modules and the HTTP API helpers.
 *
 * Internal: the public API is the export list of humhub.vue.js.
 *
 * See docs/develop/ui-js-vuejs-interop.md
 */
humhub.module('vueInternal.platform', function (module, require, $) {
    var client = require('client');
    // Built directly into humhub.core.js (not a separate humhub.module()),
    // so it is always available by the time this module's factory runs —
    // unlike ui.modal below, no ordering caveat applies here.
    var event = require('event');

    /**
     * The log of `owner` (a module of this runtime), safe to use before the ready sweep:
     * module.log is attached by the core only then, but register() already runs at
     * script-load time — the wrapper falls back to the console until then.
     * module.log briefly equals an exported wrapper itself (module.export assigns it, see the
     * `log` export of humhub.vue.js), so guard against self-reference.
     */
    var createLog = function (owner) {
        var log = {};
        var logSafe = function (level, args) {
            var attached = (owner.log && owner.log !== log) ? owner.log : null;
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

        return log;
    };

    // Named getConfig (not `config`) so it cannot collide with module.config
    // itself once exported by humhub.vue.js — module.export() does $.extend(instance,
    // exports), and module IS the instance the core already set .config on
    // (createModule(): instance.config = require('config').module(instance),
    // consumed e.g. by instance.text() via instance.config['text']). An
    // export literally named `config` would silently clobber that property
    // for every consumer of that module.
    var getConfig = function (moduleId) {
        return humhub.config.module(moduleId);
    };

    // ui.modal is registered AFTER this module within CoreApiAsset
    // (this file runs before humhub.ui.modal.js — see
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
        createLog: createLog,
        getConfig: getConfig,
        modal: modal,
        oembed: oembed,
        events: events,
        pageTitle: pageTitle,
        status: status,
        setStatusHandler: setStatusHandler,
        announce: announce,
        colorContrast: colorContrast,
        apiUrl: apiUrl,
        client: restClient,
    });
});
