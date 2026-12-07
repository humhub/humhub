import { describe, it, expect, afterEach } from 'vitest';

import '../../testEditor.js';
import MentionProvider from '../../../../../resources/js/richtext/core/plugins/mention/provider';
import {Autocomplete} from '../../../../../resources/js/richtext/core/plugins/emoji/autocomplete';

/**
 * A list of suggestions is a named listbox; the editor points to its current option, so a screen reader reads it while
 * the focus stays in the text
 */
describe("Plugin:suggestions", () => {
    const fakeView = () => ({
        dom: $('<div contenteditable="true">').appendTo('body')[0],
        _props: {translate: (text) => (text === 'Suggestions' ? 'Vorschläge' : text)},
        coordsAtPos: () => ({bottom: 0, left: 0}),
    });

    afterEach(() => {
        $('body').empty();
    });

    it("lists the mentions as options and points the editor to the current one", () => {
        const view = fakeView();
        const provider = new MentionProvider({minInput: 0});
        provider.state = {view};
        provider.$node = $('<span>').appendTo('body');
        provider.result = [{name: 'Alice', image: '<span><a href="/u/alice/"><img src="a.jpg" alt="Profile picture of Alice"></a></span>'}, {name: 'Bob'}];
        provider.update();

        const $listbox = provider.$container.find('[role="listbox"]');
        const $options = $listbox.children('[role="option"]');
        expect($listbox.attr('aria-label')).toBe('Vorschläge');
        expect($options.length).toBe(2);
        expect($options.eq(0).find('a').length).toBe(0);
        expect($options.eq(0).find('img').attr('alt')).toBe('');
        expect($options.eq(0).attr('aria-selected')).toBe('true');
        expect(view.dom.getAttribute('aria-activedescendant')).toBe($options.eq(0).attr('id'));
        expect(view.dom.getAttribute('aria-controls')).toBe($listbox.attr('id'));

        provider.next();
        expect($options.eq(0).attr('aria-selected')).toBe('false');
        expect($options.eq(1).attr('aria-selected')).toBe('true');
        expect(view.dom.getAttribute('aria-activedescendant')).toBe($options.eq(1).attr('id'));

        provider.reset();
        expect(view.dom.hasAttribute('aria-activedescendant')).toBe(false);
        expect(view.dom.hasAttribute('aria-controls')).toBe(false);
    });

    it("shows the optional description of an item as text on a second line, read after the name", () => {
        const view = fakeView();
        const provider = new MentionProvider({minInput: 0});
        provider.state = {view};
        provider.$node = $('<span>').appendTo('body');
        provider.result = [
            {name: 'Garden team', description: 'Group · 8 <b>members</b>'},
            {name: 'Bob'},
            {name: 'Alice', image: '<span class="avatar"><img src="a.jpg" alt=""></span>', description: 'Gardener'},
        ];
        provider.update();

        const $options = provider.$container.find('[role="option"]');
        const $description = $options.eq(0).find('small.mention-description');
        expect($description.length).toBe(1);
        // Text, never markup
        expect($description.text()).toBe('Group · 8 <b>members</b>');
        expect($description.find('b').length).toBe(0);
        // After the name, so the option is read "name, description"
        expect($options.eq(0).text().trim()).toBe('Garden teamGroup · 8 <b>members</b>');
        // Every name of the list in a column beside the image, the line in the column of its name
        expect(provider.$container.find('[role="listbox"]').hasClass('mention-two-lines')).toBe(true);
        expect($options.eq(1).html()).toBe('<span class="mention-text">Bob</span>');
        // The image in a box of the image size, so the names line up whatever the image
        expect($options.eq(2).children('.mention-image').children('.avatar').length).toBe(1);
        expect($options.eq(2).children('.mention-text').html()).toBe('Alice<small class="mention-description">Gardener</small>');
    });

    it("keeps a list without descriptions on one line per option", () => {
        const view = fakeView();
        const provider = new MentionProvider({minInput: 0});
        provider.state = {view};
        provider.$node = $('<span>').appendTo('body');
        provider.result = [{name: 'Bob'}, {name: 'Alice', image: '<span class="avatar"></span>'}];
        provider.update();

        expect(provider.$container.find('[role="listbox"]').hasClass('mention-two-lines')).toBe(false);
        expect(provider.$container.find('[role="option"]').eq(0).html()).toBe('Bob');
        // The image as it is, without the box of a list with second lines
        expect(provider.$container.find('.mention-image').length).toBe(0);
        expect(provider.$container.find('[role="option"]').eq(1).children('.avatar').length).toBe(1);
    });

    it("lists the emojis as options of the listbox itself and points the editor to the current one", () => {
        const view = fakeView();
        const autocomplete = new Autocomplete(view);
        autocomplete.query = {from: 1, to: 4, query: 'gr'};
        autocomplete.items = [{emoji: '😀', label: 'grinning face'}, {emoji: '😁', label: 'beaming face'}];
        autocomplete.render();

        const $listbox = autocomplete.$container.find('[role="listbox"]');
        const $options = $listbox.children('[role="option"]');
        expect($listbox.prop('tagName')).toBe('UL');
        expect($listbox.attr('aria-label')).toBe('Vorschläge');
        expect(view.dom.getAttribute('aria-activedescendant')).toBe($options.eq(0).attr('id'));

        autocomplete.move(1);
        expect(view.dom.getAttribute('aria-activedescendant')).toBe(autocomplete.$container.find('[role="option"]').eq(1).attr('id'));

        autocomplete.close();
        expect(view.dom.hasAttribute('aria-activedescendant')).toBe(false);
    });

    it("says how many suggestions there are, once per number, and when there are none", () => {
        // Outside HumHub nothing is said: the editor's tests run it standalone
        const said = [];
        window.humhub = {modules: {
            ui: {status: {announce: (message) => said.push(message)}},
            util: {string: {encode: (text) => text}},
        }};

        try {
            const view = fakeView();
            const provider = new MentionProvider({minInput: 0});
            provider.state = {view};
            provider.$node = $('<span>').appendTo('body');

            provider.result = [{name: 'Alice'}, {name: 'Bob'}];
            provider.update();
            // Typing on, the same number: not said again
            provider.update();
            provider.result = [];
            provider.update();
            expect(said).toEqual(['Vorschläge: 2', 'No results']);
            expect(provider.$container.text()).toBe('No results');

            // A new list after the old one closed is said again
            provider.reset();
            provider.result = [{name: 'Alice'}, {name: 'Bob'}];
            provider.update();
            expect(said).toEqual(['Vorschläge: 2', 'No results', 'Vorschläge: 2']);
        } finally {
            delete window.humhub;
        }
    });
});
