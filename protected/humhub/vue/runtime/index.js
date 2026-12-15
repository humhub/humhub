/**
 * `@humhub/vue`, the Vue island runtime: the entry the import map points `@humhub/vue` to.
 *
 * Also the legacy module `humhub.modules.vue` (`require('vue')`) with the same API, for the code of the
 * `humhub.module()` world. It is there once the page is parsed: legacy code calls it from `init()` on.
 *
 * See docs/develop/ui-js-vuejs.md
 */
import * as api from './api.js';
import { defineElement } from './mount.js';
import { autoloadNames } from './loader.js';
import { watchNavigations } from './legacy.js';

export * from './api.js';

window.humhub.module('vue', (module, require) => {
    const { log, ...exports } = api;

    module.export(exports);
    // The module's own logger, there before the ready sweep attaches it (`log` of the API forwards to it)
    module.log = require('log').module(module);
});

// The elements of the components of other modules, which load their bundle when one appears
autoloadNames().forEach(defineElement);

watchNavigations();
