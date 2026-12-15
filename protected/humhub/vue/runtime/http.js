/**
 * The HTTP API (/api/v2, see docs/develop/concept-api.md): its URLs and a client with the verbs it uses.
 */
import { jQuery, legacy } from './legacy.js';

/**
 * `apiUrl('comment/content/5/window', {limit: 4})` → `<base>/api/v2/comment/content/5/window?limit=4`
 */
export const apiUrl = (path, params) => {
    const base = window.humhub.config.get('client', 'apiUrl') || '/api/v2/';
    let result = base.replace(/\/+$/, '') + '/' + String(path).replace(/^\/+/, '');
    const query = params ? jQuery().param(params) : '';

    if (query) {
        result += (result.includes('?') ? '&' : '?') + query;
    }

    return result;
};

const send = (method) => (url, cfg = {}) => {
    cfg.type = cfg.method = method;

    return legacy('client').ajax(url, cfg);
};

/**
 * The core client (`humhub.client`, CSRF token included) with the verbs of the API: the core endpoints update
 * records with PATCH and set the caller's relationships (like, membership) with PUT.
 */
export const client = {
    get: (...args) => legacy('client').get(...args),
    post: (...args) => legacy('client').post(...args),
    patch: send('PATCH'),
    put: send('PUT'),
    del: send('DELETE'),
};
