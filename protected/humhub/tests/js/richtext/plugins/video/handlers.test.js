import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';

/**
 * The dialog of an uploaded video or audio file in the editor offers the edit handlers of the file (as its "Open file"
 * dialog does, e.g. the subtitles): one applies the dialog, closes it and runs the handler.
 */
const handlers = [{label: 'Subtitles', icon: 'badge-cc', attributes: {'data-action-click': 'ui.modal.load'}}];
vi.mock('../../../../../resources/js/richtext/core/humhub-bridge', async (importOriginal) => ({
    ...(await importOriginal()),
    // As in HumHub: an uploaded file's source is its download URL
    filterFileUrl: (url) => (typeof url === 'string' && url.indexOf('file-guid:') === 0
        ? {url: 'https://humhub.test/file/file/download?guid=' + url.substring(10), guid: url.substring(10)}
        : {url, guid: null}),
    getFileEditHandlers: vi.fn(() => Promise.resolve(handlers)),
    runFileHandler: vi.fn(),
}));

const bridge = await import('../../../../../resources/js/richtext/core/humhub-bridge');
const {initEditor} = await import('../../testEditor.js');
const {editNode: editVideo} = await import('../../../../../resources/js/richtext/core/plugins/video/menu.js');
const {editNode: editAudio} = await import('../../../../../resources/js/richtext/core/plugins/audio/menu.js');

const flush = () => new Promise((resolve) => setTimeout(resolve));
const {NodeSelection} = await import('prosemirror-state');
// The arrow keys select a media node; Enter then opens its dialog, as the pencil on hover does
const pressEnterOn = (editor, type) => {
    const {view} = editor;
    let pos = null;
    view.state.doc.descendants((node, at) => {
        if (node.type.name === type) {
            pos = at;
        }
    });
    view.dispatch(view.state.tr.setSelection(NodeSelection.create(view.state.doc, pos)));
    const event = new KeyboardEvent('keydown', {key: 'Enter', keyCode: 13, bubbles: true, cancelable: true});
    view.dom.dispatchEvent(event);
    return event;
};
const nodeOf = (editor, type) => {
    let found = null;
    editor.view.state.doc.descendants((node) => {
        if (node.type.name === type) {
            found = node;
        }
    });
    return found;
};

describe("Plugin:video and audio, edit handlers of the file", () => {
    beforeEach(() => {
        bridge.getFileEditHandlers.mockClear();
        bridge.runFileHandler.mockClear();
    });

    afterEach(() => {
        $('.ProseMirror-prompt').remove();
    });

    it("test the dialog of an uploaded video offers the handlers of its file and runs one", async () => {
        const editor = initEditor('![My video](file-guid:abcd-1234 video controls)');

        editVideo(nodeOf(editor, 'video'), editor.context, editor.view);
        await flush();

        expect(bridge.getFileEditHandlers).toHaveBeenCalledWith('abcd-1234');
        const $button = $('.ProseMirror-prompt-actions button');
        expect($button.text().trim()).toBe('Subtitles');
        $button.trigger('click');

        expect($('.ProseMirror-prompt')).toHaveLength(0);
        expect(bridge.runFileHandler).toHaveBeenCalledWith(handlers[0]);
    });

    it("test the dialog of an audio file offers them too", async () => {
        const editor = initEditor('![Talk](file-guid:efgh-5678 audio controls)');

        editAudio(nodeOf(editor, 'audio'), editor.context, editor.view);
        await flush();

        expect(bridge.getFileEditHandlers).toHaveBeenCalledWith('efgh-5678');
        expect($('.ProseMirror-prompt-actions button')).toHaveLength(1);
    });

    it("test Enter on a selected video, audio file or image opens its dialog and keeps the node", async () => {
        for (const [markdown, type, title] of [
            ['![My video](file-guid:abcd-1234 video controls)', 'video', 'Edit video'],
            ['![Talk](file-guid:efgh-5678 audio controls)', 'audio', 'Edit audio'],
            ['![A lake](https://example.com/lake.png)', 'image', 'Edit image'],
        ]) {
            const editor = initEditor(markdown);

            const event = pressEnterOn(editor, type);

            expect(event.defaultPrevented).toBe(true);
            expect($('.ProseMirror-prompt h5').text()).toBe(title);
            expect(nodeOf(editor, type)).not.toBeNull();
            $('.ProseMirror-prompt').remove();
        }
    });

    it("test a video from elsewhere has none", async () => {
        const editor = initEditor('![My video](https://example.com/video.mp4 video controls)');

        editVideo(nodeOf(editor, 'video'), editor.context, editor.view);
        await flush();

        expect(bridge.getFileEditHandlers).not.toHaveBeenCalled();
        expect($('.ProseMirror-prompt-actions')).toHaveLength(0);
    });
});
