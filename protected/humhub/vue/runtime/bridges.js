/**
 * The platform services of the legacy modules an island uses: translations, URLs, configuration, modals, oembed
 * previews, the event bus and the page title.
 *
 * See docs/develop/ui-js-vuejs-components.md#bridge-layer-composables
 */
import { legacy } from './legacy.js';

export const i18n = {
    t: (...args) => legacy('i18n').t(...args),
    preload: (...args) => legacy('i18n').preload(...args),
};

/**
 * The URL of a route: `url('/like/like/user-list', {contentId: 4})`.
 */
export const url = (route, params) => legacy('url').to(route, params);

/**
 * The JS config of a module (`registerJsConfig()`).
 */
export const getConfig = (moduleId) => window.humhub.config.module(moduleId);

export const modal = {
    /**
     * @returns {Promise<boolean>} true when confirmed
     */
    confirm: (options) => legacy('ui.modal').confirm(options),
    /**
     * Loads a URL into the global modal.
     */
    load: (url) => legacy('ui.modal').global.load(url),
};

export const oembed = {
    load: (urls, options) => legacy('oembed').load(urls, options),
};

/**
 * The event bus of the page (`humhub.core.js`), e.g. live updates. A component unsubscribes its handler when it
 * unmounts: the bus lives as long as the page.
 */
export const events = {
    on: (type, handler) => legacy('event').on(type, handler),
    off: (type, handler) => legacy('event').off(type, handler),
    trigger: (type, data) => legacy('event').trigger(type, data),
};

/**
 * The title of the page as the platform tracks it (after a pjax navigation too), without what a component added
 * to `document.title`.
 */
export const pageTitle = () => legacy('ui.view').getTitle();
