/**
 * The API of `@humhub/vue`: what a module's Vue code imports. Everything else of the runtime is internal.
 *
 * A new function goes into the file of its responsibility and, when modules are to call it, into this list, into
 * the test shim (tests/js/support/humhubVueShim.mjs) and into tests/js/vueExports.test.js.
 *
 * See docs/develop/ui-js-vuejs-components.md#the-humhubvue-api
 */
export { register, override, lazy, isRegistered } from './components.js';
export { mountElement } from './mount.js';
export { registerSlotComponent, removeSlotComponent } from './registry/slots.js';
export { registerMenuEntry, removeMenuEntry } from './registry/menus.js';
export { registerFilterType } from './registry/filterTypes.js';
export { registerPickerSource, registerPickerImage } from './registry/pickers.js';
export { registerUploadHandler } from './uploadHandlers.js';
export { status, announce } from './status.js';
export { client, apiUrl } from './http.js';
export { i18n, url, getConfig, modal, oembed, events, pageTitle } from './bridges.js';
export { createStateStore } from './stateStore.js';
export { colorContrast } from './colorContrast.js';
export { log } from './log.js';
