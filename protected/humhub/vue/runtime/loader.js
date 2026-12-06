/**
 * Loads the bundle of the module that provides a component, on the component's first use. The JS config of the
 * `vue` module lists the components of the enabled modules (`components`: name -> module id) and the URLs of their
 * bundles (`modules`: module id -> URL), see humhub\components\VueRuntime.
 *
 * See docs/develop/ui-js-vuejs-components.md#loading-and-bundling
 */
import { isRegistered, isValidName, metaOf, nameOfTag, toTagName } from './components.js';
import { log } from './log.js';

const config = () => window.humhub.config.module('vue');

// module id -> the import of its bundle
const loading = new Map();

// A broken manifest of one module does not stop the others
export const autoloadNames = () => Object.keys(config().components || {}).filter(isValidName);

const moduleOf = (name) => (config().components || {})[name];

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
 * Makes sure the components and the components they use are registered: loads the bundles of their modules.
 *
 * @param {string[]} names
 * @returns {Promise<void>}
 */
export const ensureComponents = async (names, seen = new Set()) => {
    const next = names.filter((name) => !seen.has(name));
    next.forEach((name) => seen.add(name));

    await Promise.all(next.filter((name) => !isRegistered(name) && moduleOf(name)).map((name) => load(moduleOf(name))));

    const used = next.flatMap((name) => ((metaOf(name) || {}).uses || []).map(nameOfUse).filter(Boolean));

    if (used.length) {
        await ensureComponents(used, seen);
    }
};
