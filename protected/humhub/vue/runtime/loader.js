/**
 * Loads the bundle of the module that provides a component, and of the module whose override of it applies, on the
 * component's first use. The JS config of the `vue` module lists the components of the enabled modules
 * (`components`: name -> module id), their overrides (`overrides`: name -> module ids, the one that applies first) and
 * the URLs of their bundles (`modules`: module id -> URL), see humhub\components\VueRuntime.
 *
 * See docs/develop/ui-js-vuejs-components.md#loading-and-bundling
 */
import { isRegistered, isValidName, metaOf, nameOfTag, overridersOf, providerOf, toTagName } from './components.js';
import { log } from './log.js';

const config = () => window.humhub.config.module('vue');

// module id -> the import of its bundle
const loading = new Map();

// A broken manifest of one module does not stop the others
export const autoloadNames = () => Object.keys(config().components || {}).filter(isValidName);

// Names whose several overrides were reported
const reported = new Set();

/**
 * The name of a component by its tag (how the build records the components a template uses): a registered one, or
 * one of a module whose bundle is not loaded yet.
 */
export const nameOfUse = (tag) => nameOfTag(tag) || autoloadNames().find((name) => toTagName(name) === tag);

const load = (moduleId) => {
    const url = (config().modules || {})[moduleId];

    if (!url) {
        return Promise.resolve();
    }

    if (!loading.has(moduleId)) {
        loading.set(moduleId, import(/* @vite-ignore */ url).catch((error) => {
            loading.delete(moduleId);
            log.error('The Vue bundle of the module "' + moduleId + '" could not be loaded', error);
        }));
    }

    return loading.get(moduleId);
};

/**
 * Loads the bundle of the module that registers `key` of a registry the data of a page names (`filterType`: a filter
 * definition's type, `pickerSource`, `pickerImage`), as for a component used by name. The JS config `registrations`
 * lists the keys the modules register under a literal name.
 *
 * @param {'filterType'|'pickerSource'|'pickerImage'} kind
 * @param {string} key
 * @returns {Promise<void>|null} `null` for a key no module is known for
 */
export const ensureRegistration = (kind, key) => {
    const moduleId = ((config().registrations || {})[kind] || {})[key];

    return moduleId ? load(moduleId) : null;
};

/**
 * Makes sure the components and the components they use are registered: loads the bundles of their modules.
 *
 * @param {string[]} names
 * @returns {Promise<void>}
 */
export const ensureComponents = async (names, seen = new Set()) => {
    const next = names.filter((name) => !seen.has(name));
    next.forEach((name) => seen.add(name));

    const moduleIds = next.flatMap((name) => {
        const overriders = overridersOf(name);

        if (overriders.length > 1 && !reported.has(name)) {
            reported.add(name);
            log.warn('Vue component "' + name + '" is overridden by several modules (' + overriders.join(', ') + '): the override of "' + overriders[0] + '" applies');
        }

        return [isRegistered(name) ? null : providerOf(name), overriders[0]];
    });

    await Promise.all([...new Set(moduleIds.filter(Boolean))].map(load));

    const used = next.flatMap((name) => ((metaOf(name) || {}).uses || []).map(nameOfUse).filter(Boolean));

    if (used.length) {
        await ensureComponents(used, seen);
    }
};
