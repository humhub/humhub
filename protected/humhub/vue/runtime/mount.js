/**
 * Islands: a registered component mounted as a Vue app of its own on its custom element (`<like-button>`).
 *
 * The browser drives the lifecycle: an element mounts once it is in the document and its component is known — on
 * the first page, after a pjax navigation, in a modal, or when its component registers later — and unmounts once it
 * has left the document.
 *
 * See docs/develop/ui-js-vuejs-components.md#mounting-and-lifecycle
 */
import { createApp } from 'vue';
import { appComponent, definitionOf, isRegistered, metaOf, nameOfTag, onRegistered, registeredNames, toTagName } from './components.js';
import { ensureComponents, nameOfUse } from './loader.js';
import { categoriesOf, preloadCategories } from './translations.js';
import { jQuery, legacy } from './legacy.js';
import { log } from './log.js';

// element -> its app, or the reservation token of a mount in progress
const apps = new Map();
// element -> the promise of the mount in progress
const pending = new Map();

const isApp = (value) => !!value && typeof value.unmount === 'function';

class IslandElement extends HTMLElement {
    connectedCallback() {
        mountElement(this);
    }

    disconnectedCallback() {
        // Moved (taken out and put back in the same task): the island stays
        queueMicrotask(() => {
            if (!this.isConnected) {
                unmountElement(this);
            }
        });
    }
}

/**
 * Defines the custom element of the component `name`. Defined once, it looks the component up when an element mounts.
 */
export const defineElement = (name) => {
    const tag = toTagName(name);

    if (!customElements.get(tag)) {
        customElements.define(tag, class extends IslandElement {
            static islandName = name;
        });
    }
};

const coerce = (value, declaration) => {
    const type = (declaration && declaration.type !== undefined) ? declaration.type : declaration;
    const types = Array.isArray(type) ? type : [type];

    if (types.includes(Boolean)) {
        return value !== 'false' && value !== '0';
    }

    if (types.includes(Number) && value !== '') {
        return Number(value);
    }

    return value;
};

const IGNORED_ATTRIBUTES = ['props', 'class', 'style', 'id'];

/**
 * The props of an island: the JSON of its `props` attribute, overridden by its other attributes (kebab-case,
 * coerced to the declared Number or Boolean).
 */
const parseProps = (element, component) => {
    const props = {};
    const json = element.getAttribute('props');

    if (json) {
        try {
            Object.assign(props, JSON.parse(json));
        } catch (error) {
            log.error('Invalid JSON in the "props" attribute of <' + element.localName + '>', error);
        }
    }

    const declarations = (component.props && !Array.isArray(component.props)) ? component.props : {};

    Array.from(element.attributes).forEach(({ name, value }) => {
        if (IGNORED_ATTRIBUTES.includes(name) || name.startsWith('data-')) {
            return;
        }
        const prop = name.replace(/-([a-z])/g, (match, character) => character.toUpperCase());
        props[prop] = coerce(value, Object.prototype.hasOwnProperty.call(declarations, prop) ? declarations[prop] : undefined);
    });

    return props;
};

// Hands a rendered subtree to the legacy ui.additions (richtext output, tooltips, widgets...). With a value
// (`v-additions="file"`), an update applies them again only when the value changed.
const additions = {
    mounted: (el) => legacy('ui.additions').applyTo(jQuery()(el)),
    updated: (el, binding) => {
        if (binding.value === undefined || binding.value !== binding.oldValue) {
            legacy('ui.additions').applyTo(jQuery()(el));
        }
    },
};

const createIsland = (name, component, element) => {
    const app = createApp(component, parseProps(element, component));

    // Every registered component is known in every island: islands nest each other by name
    registeredNames().forEach((registered) => app.component(registered, appComponent(registered)));
    app.directive('additions', additions);
    app.config.errorHandler = (error, instance, info) => {
        log.error('Vue component error in "' + name + '" (' + info + ')', error);
    };
    app.mount(element);

    return app;
};

// The component and the components it uses by name, as far as they are registered
const closureOf = (name, seen = new Set()) => {
    if (name && !seen.has(name)) {
        seen.add(name);
        ((metaOf(name) || {}).uses || []).forEach((tag) => closureOf(nameOfTag(tag), seen));
    }

    return seen;
};

const prepare = async (name) => {
    const own = isRegistered(name) ? definitionOf(name) : null;
    await ensureComponents([name]);
    // Loaded before the island renders, as a component it imports would be: a parent's mounted() finds its children
    const used = Array.from(closureOf(name)).filter((used) => used !== name).map((used) => definitionOf(used).catch((error) => {
        log.error('Vue component "' + used + '" could not be loaded', error);
    }));
    const [component] = await Promise.all([own || definitionOf(name), ...used]);
    await preloadCategories(categoriesOf(name));

    return component;
};

/**
 * Mounts the island of an element of a registered component (`<like-button>`). Elements mount on their own; for code
 * that needs the app once it is there.
 *
 * @param {HTMLElement} element
 * @returns {Promise<object|null>} the app, or `null` when it could not be mounted
 */
export const mountElement = (element) => {
    const current = apps.get(element);

    if (current) {
        return isApp(current) ? Promise.resolve(current) : pending.get(element);
    }

    const name = element.constructor.islandName || nameOfUse(element.localName);

    if (!name) {
        log.warn('No Vue component for <' + element.localName + '>');
        return Promise.resolve(null);
    }

    const token = {};
    apps.set(element, token);

    const promise = prepare(name)
        .then((component) => {
            // Unmounted, or mounted again, in the meantime
            if (apps.get(element) !== token) {
                return null;
            }

            if (!component) {
                throw new Error('No component is registered under this name');
            }

            const app = createIsland(name, component, element);
            apps.set(element, app);

            return app;
        })
        .catch((error) => {
            if (apps.get(element) === token) {
                apps.delete(element);
            }
            log.error('Vue component "' + name + '" could not be mounted', error);

            return null;
        })
        .finally(() => {
            if (pending.get(element) === promise) {
                pending.delete(element);
            }
        });

    pending.set(element, promise);

    return promise;
};

export const unmountElement = (element) => {
    const app = apps.get(element);

    apps.delete(element);
    if (isApp(app)) {
        app.unmount();
    }
};

/**
 * The app of a mounted island, or `null`.
 */
export const appOf = (element) => {
    const app = apps.get(element);

    return isApp(app) ? app : null;
};

onRegistered((name) => {
    defineElement(name);
    apps.forEach((app) => {
        if (isApp(app) && !app.component(name)) {
            app.component(name, appComponent(name));
        }
    });
});
