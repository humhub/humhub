import { describe, expect, it } from 'vitest';
import * as shim from '@humhub/vue';

await import('../../resources/js/humhub/humhub.url.js');
await import('../../resources/js/humhub/humhub.vue.js');

// The complete public API of `@humhub/vue`. A function added to one of the parts behind it
// (humhub.vueInternal.*.js) is public only once it is in the export list of humhub.vue.js,
// and then it is listed here, in the test shim and in docs/develop/ui-js-vuejs-*.md.
const EXPORTS = [
    'announce',
    'apiUrl',
    'client',
    'colorContrast',
    'createStateStore',
    'events',
    'getConfig',
    'getUploadHandlers',
    'i18n',
    'isRegistered',
    'log',
    'modal',
    'mountElement',
    'oembed',
    'pageTitle',
    'register',
    'registerFilterType',
    'registerMenuEntry',
    'registerPickerImage',
    'registerPickerSource',
    'registerSlotComponent',
    'registerUploadHandler',
    'removeMenuEntry',
    'removeSlotComponent',
    'setStatusHandler',
    'status',
    'unmountElement',
    'url',
];

// What humhub.module() itself puts on every module (see humhub.core.js, and setup.mjs here)
const MODULE_KEYS = ['id', 'config', 'text', 'export'];

describe('@humhub/vue', () => {
    it('exports exactly its public API', () => {
        const exported = Object.keys(globalThis.humhub.modules.vue).filter((key) => !MODULE_KEYS.includes(key));

        expect(exported.sort()).toEqual(EXPORTS);
    });

    it('has every export defined', () => {
        EXPORTS.forEach((name) => {
            expect(globalThis.humhub.modules.vue[name], name).toBeDefined();
        });
    });

    it('is mirrored by the test shim', () => {
        expect(Object.keys(shim).sort()).toEqual(EXPORTS);
    });
});
