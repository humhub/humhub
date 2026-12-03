import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { createUploadQueue } from '../../vue/upload/uploadQueue.js';
import { uploadFile, uploadFiles } from '../../vue/upload/uploadClient.js';
import { uploadHandlerFor } from '../../vue/upload/uploadHandlers.js';
import UploadField from '../../vue/UploadField.vue';
import FileRow from '../../vue/FileRow.vue';

await import('../../resources/js/humhub/humhub.url.js');
await import('../../resources/js/humhub/humhub.vue.js');

const vueModule = globalThis.humhub.modules.vue;
const { logCalls } = globalThis.humhubStubs;
const fileConfig = globalThis.humhub.config.module('file');

const video = (name = 'clip.mp4') => new File(['0123456789'], name, { type: 'video/mp4' });
const pdf = (name = 'doc.pdf') => new File(['x'], name, { type: 'application/pdf' });
const streamed = (name) => ({ guid: `guid-${name}`, fileName: name, mimeType: 'video/mp4', size: 10 });
const tick = () => new Promise((resolve) => setTimeout(resolve, 0));

/** A handler for videos whose uploads the test settles; every call is recorded. */
let uploads;
const videoHandler = (overrides = {}) => ({
    accepts: (file) => file.type.startsWith('video/'),
    upload: (file, options) => new Promise((resolve, reject) => {
        uploads.push({ file, options, resolve, reject });
    }),
    ...overrides,
});

/** Every request to the file API, held open until the test answers it. */
let requests;

beforeEach(() => {
    uploads = [];
    requests = [];
    logCalls.error.length = 0;
    vueModule.registerUploadHandler('video', videoHandler());
    vueModule.registerUploadHandler('other', { accepts: () => false, upload: vi.fn() });
    globalThis.humhubStubs.client.post = (url, cfg) => {
        const request = { url, cfg };
        const promise = new Promise((resolve, reject) => {
            request.resolve = resolve;
            request.reject = reject;
        });
        promise.abort = vi.fn();
        request.promise = promise;
        requests.push(request);
        return promise;
    };
});

describe('upload handler registry', () => {
    it('gives the first registered handler that accepts the file, asked once per file', () => {
        const accepts = vi.fn(() => true);
        vueModule.registerUploadHandler('other', { accepts, upload: vi.fn() });
        const file = pdf();

        expect(uploadHandlerFor(video()).upload).toBe(vueModule.getUploadHandlers()[0].upload);
        expect(uploadHandlerFor(file).accepts).toBe(accepts);
        uploadHandlerFor(file);
        expect(accepts).toHaveBeenCalledTimes(1);
    });

    it('gives null when no handler accepts the file', () => {
        expect(uploadHandlerFor(pdf())).toBeNull();
    });

    it('replaces a handler registered under the same id', () => {
        vueModule.registerUploadHandler('video', videoHandler({ accepts: () => false }));

        expect(uploadHandlerFor(video())).toBeNull();
        expect(vueModule.getUploadHandlers()).toHaveLength(2);
    });

    it('refuses a handler without accepts() or upload() at error level', () => {
        vueModule.registerUploadHandler('broken', { accepts: () => true });
        vueModule.registerUploadHandler('', videoHandler());

        expect(logCalls.error).toHaveLength(2);
        expect(vueModule.getUploadHandlers()).toHaveLength(2);
    });

    it('skips a handler whose accepts() throws', () => {
        vueModule.registerUploadHandler('video', videoHandler({ accepts: () => { throw new Error('boom'); } }));
        vueModule.registerUploadHandler('other', videoHandler());

        expect(uploadHandlerFor(video())).not.toBeNull();
        expect(logCalls.error).toHaveLength(1);
    });
});

describe('uploadFile with an upload handler', () => {
    it('hands an accepted file to the handler and answers like the file API', async () => {
        vueModule.registerUploadHandler('video', videoHandler());
        const onProgress = vi.fn();

        const promise = uploadFile(video(), onProgress);
        await tick();

        expect(requests).toHaveLength(0);
        expect(uploads[0].options.target).toBe('attachment');
        uploads[0].options.onProgress(40);
        expect(onProgress).toHaveBeenCalledWith(40);

        uploads[0].resolve(streamed('clip.mp4'));
        await expect(promise).resolves.toEqual({ results: [streamed('clip.mp4')], errors: [] });
    });

    it('sends the other files to the file API', () => {
        vueModule.registerUploadHandler('video', videoHandler());

        uploadFile(pdf());

        expect(requests).toHaveLength(1);
        expect(uploads).toHaveLength(0);
    });

    it('aborts the handler through its signal', async () => {
        vueModule.registerUploadHandler('video', videoHandler());

        const promise = uploadFile(video());
        promise.catch(() => {});
        await tick();
        promise.abort();

        expect(uploads[0].options.signal.aborted).toBe(true);
    });
});

describe('the upload queue with an upload handler', () => {
    const rowHandlers = () => ({ onProgress: vi.fn(), onDone: vi.fn(), onFail: vi.fn() });

    beforeEach(() => {
        vueModule.registerUploadHandler('video', videoHandler());
    });

    it('settles the row with the handler\'s file', async () => {
        const queue = createUploadQueue();
        const row = rowHandlers();
        queue.add(video(), row);
        await tick();

        uploads[0].options.onProgress(50);
        uploads[0].resolve(streamed('clip.mp4'));
        await tick();

        expect(row.onProgress).toHaveBeenCalledWith(50);
        expect(row.onDone).toHaveBeenCalledWith(streamed('clip.mp4'));
    });

    it('fails the row with the handler\'s message', async () => {
        const queue = createUploadQueue();
        const row = rowHandlers();
        queue.add(video(), row);
        await tick();

        uploads[0].reject(new Error('The video is too long.'));
        await tick();

        expect(row.onFail).toHaveBeenCalledWith('The video is too long.');
    });

    it('fails the row when the handler resolves without a file', async () => {
        const queue = createUploadQueue();
        const row = rowHandlers();
        queue.add(video(), row);
        await tick();

        uploads[0].resolve(null);
        await tick();

        expect(row.onFail).toHaveBeenCalledWith('The upload failed.');
    });

    it('cancels the handler\'s upload when the row is removed, without a handler call', async () => {
        const queue = createUploadQueue();
        const row = rowHandlers();
        const key = queue.add(video(), row);
        await tick();

        queue.abort(key);
        uploads[0].reject(new Error('aborted'));
        await tick();

        expect(uploads[0].options.signal.aborted).toBe(true);
        expect(row.onFail).not.toHaveBeenCalled();
    });
});

describe('uploadFiles with an upload handler', () => {
    it('uploads the other files in one request and merges the answers', async () => {
        vueModule.registerUploadHandler('video', videoHandler());
        const onProgress = vi.fn();

        const promise = uploadFiles([pdf('a.pdf'), video('v.mp4'), video('w.mp4')], onProgress, 'richtext');
        await tick();

        expect(requests).toHaveLength(1);
        expect(requests[0].cfg.data.getAll('files[]').map((file) => file.name)).toEqual(['a.pdf']);
        expect(uploads.map((upload) => upload.options.target)).toEqual(['richtext', 'richtext']);

        requests[0].resolve({ results: [{ guid: 'guid-a', fileName: 'a.pdf' }], errors: [] });
        uploads[0].resolve(streamed('v.mp4'));
        uploads[1].reject(new Error('Refused.'));

        await expect(promise).resolves.toEqual({
            results: [{ guid: 'guid-a', fileName: 'a.pdf' }, streamed('v.mp4')],
            errors: [{ fileName: 'w.mp4', messages: ['Refused.'] }],
        });
    });
});

describe('uploadFiles with a failing file API request', () => {
    it('rejects with the response', async () => {
        const promise = uploadFiles([pdf('a.pdf'), video('v.mp4')]);
        await tick();
        requests[0].reject({ status: 413 });

        await expect(promise).rejects.toEqual({ status: 413 });
    });
});

describe('UploadField with an upload handler', () => {
    let wrapper;
    let upload;

    beforeEach(() => {
        upload = fileConfig.upload;
        fileConfig.upload = { ...upload, maxFileSize: 5 };
        vueModule.registerUploadHandler('video', videoHandler());
    });

    afterEach(() => {
        wrapper?.unmount();
        fileConfig.upload = upload;
    });

    it('leaves the size limit of a file it takes to the handler and keeps the row and busy state', async () => {
        wrapper = mount(UploadField, {
            props: { attribute: 'fileList', 'onUpdate:modelValue': (files) => wrapper.setProps({ modelValue: files }) },
            global: { directives: { additions: {} }, components: { FileRow } },
        });

        // 10 bytes, over the limit of 5
        wrapper.vm.addFiles([video('big.mp4')]);
        await nextTick();
        await tick();

        expect(wrapper.find('.file-row.is-invalid').exists()).toBe(false);
        expect(uploads).toHaveLength(1);
        expect(wrapper.emitted('busy')).toEqual([[true]]);

        uploads[0].resolve(streamed('big.mp4'));
        await flushPromises();

        expect(wrapper.emitted('update:modelValue').at(-1)[0]).toEqual([streamed('big.mp4')]);
        expect(wrapper.emitted('busy').at(-1)).toEqual([false]);
    });
});
