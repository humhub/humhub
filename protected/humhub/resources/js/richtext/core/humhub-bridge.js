// TODO: enable global default config e.g. for emoji, locale, etc

export const isHumhub = () => {
    return humhub && humhub.modules;
}

export const showSuccessNotify = (message) => {
    if (isHumhub) {
        humhub.modules.ui.status.success(message);
    }
}

/**
 * Says a message to screen readers without showing it (`humhub.ui.status.announce()`, WCAG 4.1.3), nothing outside HumHub
 *
 * @param {string} message
 */
export function announce(message) {
    const modules = window.humhub && window.humhub.modules;
    const status = modules && modules.ui && modules.ui.status;
    if (status && typeof status.announce === 'function') {
        status.announce(message);
    }
}

export function onDocumentReady(callback) {
    if (!window.humhub) {
        return $(document).ready(() => {
            callback.call(null, false);
        });
    }

    humhub.event.on('humhub:ready', callback);
}

/**
 * The emoji configuration of the platform: `dataUrl` and `locale` of the picker data (see \humhub\helpers\EmojiHelper)
 */
export function getEmojiConfig() {
    if (!window.humhub || !window.humhub.config) {
        return {};
    }

    return humhub.config.get('ui.richtext.prosemirror', 'emoji', {});
}

export function isSmallView() {
    if (!window.humhub) {
        return getClientWidth() <= 767;
    }

    return isHumhub() ? humhub.modules.ui.view.isSmall() : null;
}

const getClientWidth = () => {
    return window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;
};

export function getUserLocale() {
    if (!window.humhub) {
        return (navigator.languages && navigator.languages.length) ? navigator.languages[0] : navigator.language;
    }

    return isHumhub() ? humhub.modules.user.config.locale.split("-")[0] : null;
}

export function filterFileUrl(url, mode) {
    if (!window.humhub) {
        return {url: url, guid: null};
    }

    return isHumhub()
        ? humhub.modules.file.filterFileUrl(url, mode)
        // Outside of HumHub there is no file module: return the same {url, guid} shape, resolving `file-guid:` urls
        : {
            url: url,
            guid: typeof url === 'string' && url.indexOf('file-guid:') === 0 ? url.substring('file-guid:'.length) : null,
        };
}

export function getLoaderWidget() {
    if (!isHumhub()) {
        return $('<div class="loader">loading...</div>');
    }

    return humhub.require('ui.loader').set($('<span class="ProseMirror-placeholder">'), {
        span: true,
        size: '8px',
        css: {
            padding: '0px',
            width: '60px'
        }
    });
}

export function encode(str) {
    if (!window.humhub) {
        return $('<div/>').text(str).html();
    }

    return isHumhub() ? humhub.modules.util.string.encode(str) : str;
}

// TODO: Implement oembed provider interface
export function loadOembeds(urls) {
    if (!window.humhub) {
        return Promise.resolve([]);
    }

    return humhub.require('oembed').load(urls);
}

export function getOembed(url) {
    if (!window.humhub) {
        return null;
    }

    return humhub.require('oembed').get(url);
}

/**
 * Mounts a registered Vue component of the platform on a new element at the end of the page and returns that element,
 * or null without the Vue runtime or the component. Removing the element unmounts it. `onFail` runs when the mount fails.
 */
export function mountVueComponent(name, props, onFail) {
    const vue = window.humhub && humhub.modules && humhub.modules.vue;

    if (!vue || typeof vue.isRegistered !== 'function' || !vue.isRegistered(name)) {
        return null;
    }

    // The component's element, as toTagName() of the Vue runtime: ImageAltTextModal -> image-alt-text-modal
    const tag = name.replace(/([a-z0-9])([A-Z])/g, '$1-$2').replace(/([A-Z])([A-Z][a-z])/g, '$1-$2').toLowerCase();
    const host = document.createElement(tag);
    host.setAttribute('props', JSON.stringify(props || {}));
    document.body.appendChild(host);

    Promise.resolve(vue.mountElement(host)).then((app) => {
        if (!app) {
            host.remove();
            onFail && onFail();
        }
    });

    return host;
}

// TODO: Implement upload provider interface
export function getWidgetInstance(selector) {
    if (!window.humhub) {
        return null;
    }

    humhub.require('ui.widget.Widget').instance($(selector));
}

/**
 * The edit handlers of an uploaded file, as its "Open file" dialog offers them (e.g. the subtitles of a video):
 * `[{label, icon, attributes}]` from `GET /api/v2/file/<guid>/handlers`; none outside HumHub or on an error.
 */
export function getFileEditHandlers(guid) {
    const humhub = window.humhub;
    if (!guid || !humhub || !humhub.modules || !humhub.modules.client) {
        return Promise.resolve([]);
    }

    const api = (humhub.config.get('client', 'apiUrl') || '/api/v2/').replace(/\/+$/, '');
    return Promise.resolve(humhub.modules.client.get(api + '/file/' + encodeURIComponent(guid) + '/handlers'))
        .then((response) => (response && response.results) || [])
        .catch(() => []);
}

/**
 * Runs a file handler as its link in the "Open file" dialog does: through its attributes (`data-action-click` of
 * humhub.action, or an `href`), on an element of its own for the moment of the click.
 */
export function runFileHandler(handler) {
    const attributes = (handler && handler.attributes) || {};
    const element = document.createElement(attributes.href ? 'a' : 'button');
    if (!attributes.href) {
        element.type = 'button';
    }
    Object.keys(attributes).forEach((name) => element.setAttribute(name, attributes[name]));
    element.setAttribute('data-action-process', 'file-handler');
    element.hidden = true;
    document.body.appendChild(element);
    element.click();
    setTimeout(() => element.remove());
}
