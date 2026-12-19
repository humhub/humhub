import { beforeEach, describe, expect, it, vi } from 'vitest';

/**
 * A video of a rich text plays in the text, with the subtitles of its file as tracks (WCAG 1.2.2): the player offers
 * them itself (its CC button or menu).
 */

// The rendered text of the editor bundle, the widget base and the viewer, as far as the display widget uses them
let rendered = '';
globalThis.prosemirror = {
    MarkdownEditor: class {
        render() {
            return rendered;
        }
    },
    MentionProvider: function () {},
};
globalThis.humhub.modules['ui.widget'] = {
    Widget: {
        extend: () => function (node, options) {
            this.$ = $(node);
            this.options = options || {};
            this.init();
        },
    },
};
globalThis.humhub.modules.util = { object: { inherits: () => {} } };
// Not in jsdom; the widget turns the browser's own image resizing off
document.execCommand = () => true;
const addTracks = vi.fn();
globalThis.humhub.modules['ui.gallery'] = { addTracks };

await import('../../modules/content/resources/js/humhub.ui.richtext.prosemirror.js');

const { RichText } = globalThis.humhub.modules['ui.richtext.prosemirror'];

describe('RichText subtitles', () => {
    beforeEach(() => {
        addTracks.mockClear();
        document.body.innerHTML = '<div id="text"></div>';
    });

    it('adds the subtitles of an uploaded video as tracks, asked by the guid of its file', () => {
        rendered = '<p><video src="/f/1" data-file-guid="g-1" controls></video><video src="https://example.com/x.mp4"></video></p>';

        new RichText(document.getElementById('text'));

        expect(addTracks).toHaveBeenCalledOnce();
        expect(addTracks).toHaveBeenCalledWith(document.querySelector('video[data-file-guid]'), '/api/v2/file/g-1/variants');
    });

    it('adds nothing to an audio file, whose player shows no subtitles', () => {
        rendered = '<p><audio src="/f/2" data-file-guid="g-2" controls></audio></p>';

        new RichText(document.getElementById('text'));

        expect(addTracks).not.toHaveBeenCalled();
    });
});
