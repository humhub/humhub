/**
 * The translations a component needs: the categories the build found in it, in the files it imports and in the
 * components it uses by name (see `metaOf()`), and those it declares itself (`i18nCategories`).
 *
 * See docs/develop/ui-js-vuejs-components.md#translations
 */
import { reactive } from 'vue';
import { loadedDefinitionOf, metaOf, nameOfTag } from './components.js';
import { legacy } from './legacy.js';
import { log } from './log.js';

/**
 * @param {string} name a registered component
 * @returns {string[]}
 */
export const categoriesOf = (name, seen = new Set()) => {
    if (!name || seen.has(name)) {
        return [];
    }
    seen.add(name);

    const meta = metaOf(name) || {};
    const definition = loadedDefinitionOf(name);
    const categories = new Set([...(meta.i18n || []), ...((definition && definition.i18nCategories) || [])]);

    (meta.uses || []).forEach((tag) => categoriesOf(nameOfTag(tag), seen).forEach((category) => categories.add(category)));

    return Array.from(categories);
};

/**
 * Loads the translations of the categories. A failure is logged and resolves: texts then show untranslated.
 *
 * @returns {Promise<void>}
 */
export const preloadCategories = (categories) => {
    if (!categories.length) {
        return Promise.resolve();
    }

    let preload;
    try {
        preload = Promise.resolve(legacy('i18n').preload(categories));
    } catch (error) {
        preload = Promise.reject(error);
    }

    return preload.then(() => undefined, (error) => {
        log.warn('Translation preload failed for ' + categories.join(', '), error);
    });
};

// Bumped when translations asked for by translationsReady() arrived
const arrivals = reactive({ count: 0 });
const requested = new Set();
const failed = new Set();

/**
 * Whether the translations of the categories are there, for an entry another module renders inside an island (a
 * slot component, a menu entry). Loads the missing ones; reactive, so a computed calling it re-evaluates once they
 * are there.
 *
 * @param {string[]|undefined} categories
 * @returns {boolean}
 */
export const translationsReady = (categories) => {
    void arrivals.count;

    const i18n = legacy('i18n');
    const missing = (categories || []).filter((category) => !i18n.isLoaded(category));

    if (!missing.length) {
        return true;
    }

    const toRequest = missing.filter((category) => !requested.has(category));

    if (toRequest.length) {
        toRequest.forEach((category) => requested.add(category));
        i18n.preload(toRequest).then(() => {
            arrivals.count++;
        }, (error) => {
            // Shown in the source language rather than not at all
            log.warn('Translation preload failed for ' + toRequest.join(', '), error);
            toRequest.forEach((category) => {
                requested.delete(category);
                failed.add(category);
            });
            arrivals.count++;
        });
    }

    return missing.every((category) => failed.has(category));
};
