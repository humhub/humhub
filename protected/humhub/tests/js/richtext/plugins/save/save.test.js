import { describe, it, expect, beforeEach, vi } from 'vitest';

import { initEditor } from '../../testEditor.js';
import MentionProvider from '../../../../../resources/js/richtext/core/plugins/mention/provider';

/**
 * Ctrl+S clicks the submit button of the editor's form, as a user would: a disabled button or one whose click is
 * stopped (a submit button that waits for uploads, `file.Upload.lockWhileUploading()`) sends nothing.
 */
describe("Plugin:save", () => {
    let button;
    let sent;

    beforeEach(() => {
        const stage = document.getElementById('stage');
        let form = stage.closest('form');
        if (!form) {
            form = document.createElement('form');
            stage.parentNode.insertBefore(form, stage);
            form.appendChild(stage);
            form.addEventListener('submit', (event) => event.preventDefault());
        }
        form.querySelectorAll('button').forEach((el) => el.remove());
        form.insertAdjacentHTML('beforeend', '<button type="submit">Send</button>');
        button = form.querySelector('button');
        // As the action handler HumHub binds on the button itself
        sent = vi.fn();
        $(button).on('click', sent);
    });

    // The plugin comes with the mention provider, as in every form of HumHub
    const init = () => initEditor({edit: true, mention: {provider: new MentionProvider({})}}, 'Test');

    const pressCtrlS = (editor) => {
        editor.view.dom.dispatchEvent(new KeyboardEvent('keydown', {key: 's', ctrlKey: true, bubbles: true, cancelable: true}));
    };

    it("test Ctrl+S clicks the submit button of the form", () => {
        const editor = init();
        pressCtrlS(editor);
        expect(sent).toHaveBeenCalledOnce();
    });

    it("test Ctrl+S sends nothing through a disabled submit button", () => {
        const editor = init();
        button.disabled = true;
        pressCtrlS(editor);
        expect(sent).not.toHaveBeenCalled();
    });

    it("test Ctrl+S sends nothing when the click is stopped before the button's own handlers", () => {
        const editor = init();
        button.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopImmediatePropagation();
        }, true);
        pressCtrlS(editor);
        expect(sent).not.toHaveBeenCalled();
    });
});
