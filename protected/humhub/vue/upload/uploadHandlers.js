/**
 * The upload handlers of the modules (`registerUploadHandler()` of `@humhub/vue`): a file a handler accepts is
 * uploaded by it instead of `POST /api/v2/file`, and its answer given the contract of `uploadClient.js`, so the
 * callers do not tell the two apart. Internal (a subdirectory of `vue/`, not registered).
 *
 * PROVISIONAL: the handlers are an interim hook, not part of the documented API, to be replaced by a future core
 * approach for files whose content lives in another system.
 *
 * @since 1.20
 */
import { log } from '@humhub/vue';
import { getUploadHandlers } from '../runtime/uploadHandlers.js';

// Each file is decided once: the size check, the upload and a second look agree
const decided = new WeakMap();

/**
 * @param {File} file
 * @returns {?{accepts: Function, upload: Function}} the first registered handler accepting the file
 */
export function uploadHandlerFor(file) {
    if (!decided.has(file)) {
        decided.set(file, getUploadHandlers().find((handler) => {
            try {
                return handler.accepts(file);
            } catch (e) {
                log.error(e);
                return false;
            }
        }) || null);
    }

    return decided.get(file);
}

/**
 * @param {File} file
 * @param {?(percent: number) => void} onProgress
 * @param {string} target `'attachment'` or `'richtext'`
 * @returns {?Promise} `null` when no handler takes the file, else a promise like `uploadFile()`'s: it resolves
 *   with `{results: [<file>], errors: []}`, a refused file is one of `errors`, and its `abort()` cancels the upload
 */
export function uploadByHandler(file, onProgress, target) {
    const handler = uploadHandlerFor(file);
    if (!handler) {
        return null;
    }

    const controller = new AbortController();
    const promise = Promise.resolve()
        .then(() => handler.upload(file, { onProgress: onProgress || (() => {}), signal: controller.signal, target }))
        .then(
            (uploaded) => ({ results: uploaded && uploaded.guid ? [uploaded] : [], errors: [] }),
            (error) => ({ results: [], errors: [{ fileName: file.name, messages: [error && error.message].filter(Boolean) }] }),
        );
    promise.abort = () => controller.abort();

    return promise;
}

/**
 * Several files at once (the editor): those a handler takes go through it, the others in one request of `post`.
 *
 * @param {File[]} files
 * @param {string} target see `uploadByHandler()`
 * @param {(files: File[]) => Promise} post uploads the other files
 * @returns {?Promise} `null` when no handler takes any of the files, else the merged answers
 */
export function uploadByHandlers(files, target, post) {
    const rest = files.filter((file) => !uploadHandlerFor(file));
    if (rest.length === files.length) {
        return null;
    }

    const answers = files.filter((file) => !rest.includes(file)).map((file) => uploadByHandler(file, null, target));

    return Promise.all(rest.length ? [post(rest), ...answers] : answers).then((all) => ({
        results: all.flatMap((answer) => answer.results || []),
        errors: all.flatMap((answer) => answer.errors || []),
    }));
}
