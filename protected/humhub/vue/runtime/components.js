/**
 * The component registry: components by their platform-wide name, and the overrides of modules and themes.
 *
 * See docs/develop/ui-js-vuejs-components.md#component-registry
 */
import { reactive } from 'vue';
import { log } from './log.js';
import { isValidName, toTagName } from './names.mjs';

export { NAME_PATTERN, isValidName, toTagName } from './names.mjs';

// name -> { base, module: [...], theme: [...] }: the registration and the overrides ({component, module}) in the
// order they arrived
const entries = new Map();
// tag -> name
const tags = new Map();
// Bumped on every change, so that a computed reading isRegistered() follows later registrations
const generation = reactive({ count: 0 });
const listeners = new Set();

const vueConfig = () => (window.humhub && window.humhub.config && window.humhub.config.module('vue')) || {};

/**
 * The module that provides `name` (JS config `vue`, see humhub\components\VueRuntime), or `undefined`.
 */
export const providerOf = (name) => (vueConfig().components || {})[name];

/**
 * The modules that override `name` (JS config `vue`): the order in which they win, the themes first.
 *
 * @returns {string[]}
 */
export const overridersOf = (name) => (vueConfig().overrides || {})[name] || [];

// Of the overrides of one layer: that of the module first in overridersOf(), else the last one that arrived
const winnerOf = (layer, name) => {
    const ranked = overridersOf(name);
    const listed = ranked.map((moduleId) => layer.find((entry) => entry.module === moduleId)).find(Boolean);

    return (listed || layer.filter((entry) => !ranked.includes(entry.module)).at(-1) || {}).component;
};

/**
 * The component of `name`: the override of a theme, else of a module, else the registered one. Of several overrides
 * the one of the module first in the order of the JS config, else the one loaded last.
 */
export const componentOf = (name) => {
    const entry = entries.get(name);

    return entry ? (winnerOf(entry.theme, name) || winnerOf(entry.module, name) || entry.base) : undefined;
};

const changed = (name) => {
    generation.count++;
    listeners.forEach((listener) => listener(name));
};

const entryFor = (name) => {
    if (!isValidName(name)) {
        log.error('Invalid Vue component name "' + name + '" — PascalCase producing a dashed tag name required');
        return null;
    }

    if (!entries.has(name)) {
        const tag = toTagName(name);

        if (tags.has(tag)) {
            log.error('Vue component "' + name + '" derives tag <' + tag + '>, which is already used by "' + tags.get(tag) + '"');
            return null;
        }

        tags.set(tag, name);
        entries.set(name, { base: null, module: [], theme: [] });
    }

    return entries.get(name);
};

/**
 * Registers a component under its platform-wide name. The first registration of a name wins: another component for
 * a name that is taken is an error, see `override()`. Of two modules that provide the same name, the JS config names
 * the one that does; the registration of the other is ignored.
 *
 * @param {string} name PascalCase, e.g. `LikeButton`
 * @param {object} component
 * @param {{module?: string}} options `module`: the module that registers it, passed by the build
 */
export const register = (name, component, options = {}) => {
    const entry = entryFor(name);

    if (!entry) {
        return;
    }

    if (!component) {
        log.error('No component given for Vue component "' + name + '"');
        return;
    }

    const provider = providerOf(name);
    if (options.module && provider && options.module !== provider) {
        log.warn('Vue component "' + name + '" of the module "' + options.module + '" is ignored: the module "' + provider + '" provides it too');
        return;
    }

    if (entry.base) {
        if (entry.base !== component) {
            log.error('Vue component "' + name + '" is already registered — use override() to replace it');
        }
        return;
    }

    entry.base = component;
    changed(name);
};

/**
 * Replaces the component registered (or yet to be registered) under `name`. A theme's override wins over a module's;
 * of several, the one of the module first in the order of the JS config, else the one loaded last. Islands mounted
 * before keep the component they mounted with.
 *
 * @param {string} name
 * @param {object} component
 * @param {{theme?: boolean, module?: string}} options `theme: true` for the override of a theme; `module`: the module
 *   that overrides, passed by the build
 */
export const override = (name, component, options = {}) => {
    const entry = entryFor(name);

    if (!entry) {
        return;
    }

    if (!component) {
        log.error('No component given to override Vue component "' + name + '"');
        return;
    }

    const layer = options.theme ? entry.theme : entry.module;

    if (!layer.some((existing) => existing.component === component)) {
        layer.push({ component, module: options.module || null });
        changed(name);
    }
};

/**
 * Whether a component is registered under `name`. Reactive: a computed calling it follows later registrations.
 */
export const isRegistered = (name) => {
    void generation.count;

    return !!componentOf(name);
};

/**
 * Read for its dependency only: a computed calling it re-evaluates once a component registers.
 */
export const trackComponents = () => {
    void generation.count;
};

export const onRegistered = (listener) => {
    listeners.add(listener);
};

export const registeredNames = () => Array.from(entries.keys()).filter((name) => !!componentOf(name));

export const nameOfTag = (tag) => tags.get(tag);

/**
 * What the build found in the component of `name` and the files it imports: the categories it translates with
 * (`i18n`) and the tags of the components its templates use (`uses`), or `null`.
 *
 * @returns {{i18n: string[], uses: string[]}|null}
 */
export const metaOf = (name) => {
    const component = componentOf(name);

    return (component && component.__hhMeta) || null;
};
