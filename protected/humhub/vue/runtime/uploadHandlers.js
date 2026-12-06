/**
 * Upload handlers: a module uploads the files it accepts itself (e.g. a video streamed to a media service) instead of
 * `POST /api/v2/file`, in the Vue upload paths (`vue/upload/uploadHandlers.js`).
 *
 * PROVISIONAL: an interim hook, not part of the documented API, to be replaced by a core approach for files whose
 * content lives in another system.
 */
import { log } from './log.js';

// id -> handler
const handlers = {};

/**
 * `handler.accepts(file)` tells whether it takes a browser `File`, `handler.upload(file, {onProgress, signal,
 * target})` uploads it and resolves with the API's file shape. The first registered handler that accepts a file
 * takes it; an id registered again replaces its handler.
 *
 * @since 1.20
 */
export const registerUploadHandler = (id, handler) => {
    if (typeof id !== 'string' || !id || !handler || typeof handler.accepts !== 'function' || typeof handler.upload !== 'function') {
        log.error('Invalid upload handler "' + id + '" — a non-empty id and the functions accepts() and upload() are required');
        return;
    }

    handlers[id] = handler;
};

/**
 * The registered handlers, in the order of their registration.
 */
export const getUploadHandlers = () => Object.values(handlers);
