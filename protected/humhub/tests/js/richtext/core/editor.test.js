import { describe, it, expect } from 'vitest';
/* jshint -W024 */
/* jshint expr:true */

import {initEditor, serialize, toHtml, viewToHtml} from '../testEditor.js';

describe("MarkdownEditor:init", () => {
    it("test initializing the editor", () => {
        let editor = initEditor();
        expect(editor).to.not.be.null;
        expect(editor.$).to.not.be.null;
        expect(editor.$.attr('id')).to.equal('stage');
        expect(editor.isEmpty()).to.be.true;
        expect(editor.$.data('richtextInstance')).to.equal(editor);
    });

    it("test initializing the editor with text", () => {
        let editor = initEditor('Hello');
        expect(editor).to.not.be.null;
        expect(editor.$).to.not.be.null;
        expect(editor.$.attr('id')).to.equal('stage');
        expect(editor.isEmpty()).to.be.false;
        expect(editor.serialize()).to.equal('Hello');
    });

    it("test overwriting the editor instance", () => {
        let editor = initEditor('Editor1');
        let editor1Context = editor.context;
        let editor2 = initEditor('Editor2');
        let editor2Context = editor2.context;
        expect(editor1Context).not.to.equal(editor2Context);
        expect(serialize()).to.equal('Editor2');
        expect(editor.$.data('richtextInstance')).to.equal(editor2);
    });

    it("puts the caret at the end of the text when focused at the end", () => {
        let editor = initEditor('First paragraph\n\nSecond paragraph');
        editor.focus();
        expect(editor.view.state.selection.from).to.equal(1);

        editor.focus(true);
        const doc = editor.view.state.doc;
        expect(editor.view.state.selection.from).to.equal(doc.content.size - 1);
        expect(editor.view.state.selection.empty).to.be.true;
    });

    it("test editor destroy removes the editor view", () => {
        let editor = initEditor('Initial content');
        editor.destroy();
        expect(editor.$.html()).to.be.empty
    });

    it("test editor clear resets the editor view", () => {
        let editor = initEditor('Initial content');
        editor.clear();
        expect(serialize()).to.be.empty
    });

    it("test editor transformToView and back", () => {
        let editor = initEditor('## Initial content');
        let view = editor.transformToView();
        expect(viewToHtml(view)).equal('<h2>Initial content</h2>');
        editor = view.transformToEditor();
        expect(toHtml()).to.equal('<h2>Initial content</h2>');
    });
});
