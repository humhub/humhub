/**
 * The component registry: components by their platform-wide name, and the overrides of modules and themes.
 *
 * See docs/develop/ui-js-vuejs-components.md#component-registry
 */
import { defineAsyncComponent, reactive } from 'vue';
import { log } from './log.js';

// PascalCase; its tag form must contain a dash, as the name of a custom element (LikeButton -> like-button)
export const NAME_PATTERN = /^[A-Z][A-Za-z0-9]*$/;

export const toTagName = (name) => name
    // likeButton -> like-Button
    .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
    // PDFViewer -> PDF-Viewer
    .replace(/([A-Z])([A-Z][a-z])/g, '$1-$2')
    .toLowerCase();

export const isValidName = (name) => typeof name === 'string' && NAME_PATTERN.test(name) && toTagName(name).includes('-');

const LAZY = Symbol('humhub.vue.lazy');

/**
 * A component loaded on its first use: `register('MembersMap', lazy(() => import('./MembersMap.vue')))`.
 *
 * @param {function(): Promise} load
 * @param {{i18n: string[], uses: string[]}|null} meta what the build found in the component (see `metaOf()`)
 */
export const lazy = (load, meta) => ({ [LAZY]: { load, meta: meta || null, promise: null, resolved: null, async: null } });

const lazyOf = (component) => (component && typeof component === 'object' ? component[LAZY] : undefined);

const load = (entry) => {
    entry.promise ??= entry.load().then((module) => {
        entry.resolved = (module && module.default) || module;
        return entry.resolved;
    }, (error) => {
        entry.promise = null;
        throw error;
    });

    return entry.promise;
};

// name -> { base, module: [...], theme: [...] }: the registration and the overrides in the order they arrived
const entries = new Map();
// tag -> name
const tags = new Map();
// Bumped on every change, so that a computed reading isRegistered() follows later registrations
const generation = reactive({ count: 0 });
const listeners = new Set();

const current = (name) => {
    const entry = entries.get(name);

    return entry ? (entry.theme.at(-1) || entry.module.at(-1) || entry.base) : undefined;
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
 * a name that is taken is an error, see `override()`.
 *
 * @param {string} name PascalCase, e.g. `LikeButton`
 * @param {object} component the component, or `lazy(() => import('./LikeButton.vue'))`
 */
export const register = (name, component) => {
    const entry = entryFor(name);

    if (!entry) {
        return;
    }

    if (!component) {
        log.error('No component given for Vue component "' + name + '"');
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
 * Replaces the component registered (or yet to be registered) under `name`. A theme's override wins over a module's,
 * of several the one loaded last. Islands mounted before keep the component they mounted with.
 *
 * @param {string} name
 * @param {object} component the component, or `lazy(...)`
 * @param {{theme?: boolean}} options `theme: true` for the override of a theme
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

    if (!layer.includes(component)) {
        layer.push(component);
        changed(name);
    }
};

/**
 * Whether a component is registered under `name`. Reactive: a computed calling it follows later registrations.
 */
export const isRegistered = (name) => {
    void generation.count;

    return !!current(name);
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

export const registeredNames = () => Array.from(entries.keys()).filter((name) => !!current(name));

export const nameOfTag = (tag) => tags.get(tag);

/**
 * The component of `name` for an app: the component, or for a lazy one the loaded component, else an async component.
 */
export const appComponent = (name) => {
    const component = current(name);
    const entry = lazyOf(component);

    if (!entry) {
        return component;
    }

    entry.async ??= defineAsyncComponent(() => load(entry));

    return entry.resolved || entry.async;
};

/**
 * The component of `name`, loaded if it is lazy.
 *
 * @returns {Promise<object|undefined>}
 */
export const definitionOf = (name) => {
    const component = current(name);
    const entry = lazyOf(component);

    return entry ? load(entry) : Promise.resolve(component);
};

/**
 * The component of `name` if it is there without loading anything, else `undefined`.
 */
export const loadedDefinitionOf = (name) => {
    const component = current(name);
    const entry = lazyOf(component);

    return entry ? (entry.resolved || undefined) : component;
};

/**
 * What the build found in the component of `name` and the files it imports: the categories it translates with
 * (`i18n`) and the tags of the components its templates use (`uses`), or `null`.
 *
 * @returns {{i18n: string[], uses: string[]}|null}
 */
export const metaOf = (name) => {
    const component = current(name);
    const entry = lazyOf(component);

    return (entry ? entry.meta : component && component.__hhMeta) || null;
};
