import { describe, it, expect, vi, afterEach } from 'vitest';

import {getFileEditHandlers, runFileHandler} from '../../../../resources/js/richtext/core/humhub-bridge';

/**
 * The edit handlers of a file in the text: asked from the file API, run through their attributes as the links of the
 * "Open file" dialog are
 */
describe("Core:humhub-bridge file handlers", () => {
    const client = window.humhub.modules.client;

    afterEach(() => {
        window.humhub.modules.client = client;
    });

    it("asks the file API for the edit handlers of a file by its guid", async () => {
        const handlers = [{label: 'Subtitles', icon: 'badge-cc', attributes: {}}];
        const get = vi.fn(() => Promise.resolve({results: handlers}));
        window.humhub.modules.client = {get};

        await expect(getFileEditHandlers('abcd-1234')).resolves.toEqual(handlers);
        expect(get).toHaveBeenCalledWith(expect.stringMatching(/\/api\/v2\/file\/abcd-1234\/handlers$/));
    });

    it("has none without a guid or when the request fails", async () => {
        window.humhub.modules.client = {get: vi.fn(() => Promise.reject(new Error('403')))};

        await expect(getFileEditHandlers(null)).resolves.toEqual([]);
        await expect(getFileEditHandlers('abcd-1234')).resolves.toEqual([]);
    });

    it("runs a handler by a click on an element with its attributes, which goes again", async () => {
        const clicked = [];
        const listener = (event) => clicked.push(event.target);
        document.addEventListener('click', listener);

        runFileHandler({label: 'Subtitles', attributes: {'data-action-click': 'ui.modal.load', 'data-action-url': '/file/subtitles?guid=g'}});
        document.removeEventListener('click', listener);

        expect(clicked).toHaveLength(1);
        expect(clicked[0].tagName).toBe('BUTTON');
        expect(clicked[0].getAttribute('data-action-click')).toBe('ui.modal.load');
        expect(clicked[0].getAttribute('data-action-url')).toBe('/file/subtitles?guid=g');
        expect(clicked[0].getAttribute('data-action-process')).toBe('file-handler');
        await new Promise((resolve) => setTimeout(resolve));
        expect(clicked[0].isConnected).toBe(false);
    });
});
