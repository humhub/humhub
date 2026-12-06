import { describe, expect, it } from 'vitest';
import * as api from '../../vue/runtime/api.js';
import * as shim from './support/humhubVueShim.mjs';

// The API of `@humhub/vue` (runtime/api.js): what modules build against. A change here is a change of the API.
const API = [
    'announce', 'apiUrl', 'client', 'colorContrast', 'createStateStore', 'events', 'getConfig', 'i18n', 'isRegistered',
    'lazy', 'log', 'modal', 'mountElement', 'oembed', 'override', 'pageTitle', 'register', 'registerFilterType',
    'registerMenuEntry', 'registerPickerImage', 'registerPickerSource', 'registerSlotComponent',
    'registerUploadHandler', 'removeMenuEntry', 'removeSlotComponent', 'status', 'url',
];

// What humhub.core.js adds to every legacy module
const MODULE_KEYS = ['config', 'export', 'id', 'initOnAjaxLoad', 'initOnPjaxLoad', 'isModule', 'require', 'text'];

describe('@humhub/vue', () => {
    it('exports exactly the listed API, each defined', () => {
        expect(Object.keys(api).sort()).toEqual(API);
        API.forEach((name) => expect(api[name], name).toBeDefined());
    });

    it('is the legacy module humhub.modules.vue with the same functions', () => {
        const vue = globalThis.humhub.modules.vue;
        const keys = Object.keys(vue).filter((key) => !MODULE_KEYS.includes(key));

        expect(keys.sort()).toEqual(API);
        API.filter((name) => name !== 'log').forEach((name) => expect(vue[name], name).toBe(api[name]));
    });

    it('is mirrored by the test shim', () => {
        expect(Object.keys(shim).sort()).toEqual(API);
    });
});
