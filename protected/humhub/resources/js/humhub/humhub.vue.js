/**
 * The `vue` module, the Vue island runtime behind `@humhub/vue`: this file holds its complete
 * export list. The parts behind it are internal and loaded before it (see CoreApiAsset::$js):
 *
 * - humhub.vueInternal.platform.js: configuration, page title, status messages, colour
 *   contrast, the bridges to the legacy modules and the HTTP API helpers
 * - humhub.vueInternal.mount.js: component registry, mounter and lifecycle of the islands
 * - humhub.vueInternal.registry.js: slot components, menu entries, filter types, picker
 *   sources and picker images
 * - humhub.vueInternal.stateStore.js: `createStateStore()`
 *
 * A new function goes into the part of its responsibility and into the export list below.
 *
 * See docs/develop/ui-js-vuejs.md
 */
humhub.module('vue', function (module, require, $) {
    var i18n = require('i18n');
    var urlModule = require('url');
    var platform = require('vueInternal.platform');
    var mount = require('vueInternal.mount');
    var registry = require('vueInternal.registry');
    var stateStore = require('vueInternal.stateStore');

    // `log` is exported for callers that want the same pre-ready-safe wrapper
    // the parts use internally (see createLog() in humhub.vueInternal.platform.js).
    // The core replaces `module.log` with the real logger at the ready sweep —
    // this wrapper only matters in the window before that happens.
    var log = platform.createLog(module);

    // id -> {accepts, upload} (see registerUploadHandler())
    var uploadHandlers = {};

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

    module.export({
        register: mount.register,
        isRegistered: mount.isRegistered,
        registerSlotComponent: registry.registerSlotComponent,
        removeSlotComponent: registry.removeSlotComponent,
        registerMenuEntry: registry.registerMenuEntry,
        removeMenuEntry: registry.removeMenuEntry,
        registerFilterType: registry.registerFilterType,
        registerPickerSource: registry.registerPickerSource,
        registerPickerImage: registry.registerPickerImage,
        // PROVISIONAL — see their own docblocks above. An interim hook for 1.20, not part of
        // the documented API surface (the docs deliberately do not mention it); to be replaced
        // by a future core approach for files whose content lives in another system.
        registerUploadHandler: registerUploadHandler,
        getUploadHandlers: getUploadHandlers,
        mountElement: mount.mountElement,
        unmountElement: mount.unmountElement,
        client: platform.client,
        i18n: i18n,
        log: log,
        getConfig: platform.getConfig,
        createStateStore: stateStore.createStateStore,
        url: function (route, params) {
            return urlModule.to(route, params);
        },
        apiUrl: platform.apiUrl,
        modal: platform.modal,
        oembed: platform.oembed,
        events: platform.events,
        status: platform.status,
        setStatusHandler: platform.setStatusHandler,
        announce: platform.announce,
        colorContrast: platform.colorContrast,
        pageTitle: platform.pageTitle,
    });
});
