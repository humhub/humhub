import { describe, it, expect, afterEach, vi } from 'vitest';

import '../testEditor.js';
import {openPrompt, TextField, CheckboxField, SelectField} from '../../../../resources/js/richtext/core/prompt';

describe("Core:prompt", () => {
    const translate = (text) => ({Text: 'Linktext', OK: 'Einfügen', Cancel: 'Abbrechen'}[text] || text);
    const keydown = (prompt, keyCode, shiftKey = false) => prompt.$form.trigger($.Event('keydown', {keyCode, shiftKey}));

    const open = () => openPrompt({
        title: 'Create a link',
        translate,
        fields: {
            text: new TextField({label: 'Text'}),
            newTab: new CheckboxField({label: 'New tab'}),
        },
        callback() {},
    });

    afterEach(() => {
        $('.ProseMirror-prompt, #opener').remove();
    });

    it("is a modal dialog named by its title", () => {
        const prompt = open();
        const $dialog = $('.ProseMirror-prompt [role="dialog"]');

        expect($dialog.attr('aria-modal')).toBe('true');
        expect($('#' + $dialog.attr('aria-labelledby')).text()).toBe('Create a link');
        prompt.close();
    });

    // As the other dialogs and forms of HumHub (UiModal, HumHubForm)
    it("looks like a modal of HumHub, its fields like a form of HumHub", () => {
        const prompt = openPrompt({
            title: 'Edit video',
            fields: {
                src: new TextField({label: 'Location', required: true}),
                float: new SelectField({label: 'Position', options: [{label: 'Normal', value: 0}]}),
                controls: new CheckboxField({label: 'Show controls'}),
            },
            callback() {},
        });
        const $root = prompt.$wrapper;

        expect($root.find('.modal-backdrop.show')).toHaveLength(1);
        const $modal = $root.find('.modal.d-block');
        expect($modal.find('.modal-dialog > .modal-content > .modal-header > h5.modal-title').text()).toBe('Edit video');
        expect($modal.find('.modal-header .btn-close').attr('aria-label')).toBe('Close');
        expect($modal.find('.modal-body .mb-3.required > label.form-label').text()).toBe('Location');
        expect($modal.find('.modal-body select').hasClass('form-select')).toBe(true);
        // The box before its label, as a checkbox of a form
        const $check = $modal.find('.modal-body .form-check');
        expect($check.children().map((i, el) => el.tagName).get()).toEqual(['INPUT', 'LABEL']);
        expect($check.find('label.form-check-label').attr('for')).toBe($check.find('input.form-check-input').attr('id'));
        expect($modal.find('.modal-footer .btn-light.ProseMirror-prompt-cancel')).toHaveLength(1);
        expect($modal.find('.modal-footer .btn-primary.ProseMirror-prompt-submit')).toHaveLength(1);

        $modal.find('.btn-close').trigger('click');
        expect(prompt.isOpen()).toBe(false);
    });

    it("closes on a click beside it, not on one inside", () => {
        const prompt = open();

        prompt.$wrapper.find('.modal-body').trigger('mousedown');
        expect(prompt.isOpen()).toBe(true);

        prompt.$wrapper.find('.modal').trigger('mousedown');
        expect(prompt.isOpen()).toBe(false);
    });

    it("labels its fields and translates the labels and buttons", () => {
        const prompt = open();

        const $text = prompt.$wrapper.find('input[type="text"]');
        const $checkbox = prompt.$wrapper.find('input[type="checkbox"]');
        expect(prompt.$wrapper.find('label[for="' + $text.attr('id') + '"]').text()).toBe('Linktext');
        expect(prompt.$wrapper.find('label[for="' + $checkbox.attr('id') + '"]').text()).toBe('New tab');
        expect(prompt.$wrapper.find('.ProseMirror-prompt-submit').text()).toBe('Einfügen');
        expect(prompt.$wrapper.find('.ProseMirror-prompt-cancel').text()).toBe('Abbrechen');
        prompt.close();
    });

    it("keeps the focus inside on Tab and Shift+Tab", () => {
        const prompt = open();
        const $close = prompt.$wrapper.find('.btn-close');
        const $submit = prompt.$wrapper.find('.ProseMirror-prompt-submit');

        $submit[0].focus();
        keydown(prompt, 9);
        expect(document.activeElement).toBe($close[0]);

        keydown(prompt, 9, true);
        expect(document.activeElement).toBe($submit[0]);
        prompt.close();
    });

    // Enter applies the dialog from a field; a focused button does what it says
    it("leaves Enter on a button to the button", () => {
        const callback = vi.fn();
        const run = vi.fn();
        const prompt = openPrompt({fields: {text: new TextField({label: 'Text', value: 'A'})}, callback});
        prompt.setActions([{label: 'Subtitles', run}]);
        const enterOn = (el) => {
            el.focus();
            const event = $.Event('keydown', {keyCode: 13});
            $(el).trigger(event);
            return event;
        };

        expect(enterOn(prompt.$wrapper.find('.ProseMirror-prompt-actions button')[0]).isDefaultPrevented()).toBe(false);
        expect(enterOn(prompt.$wrapper.find('.ProseMirror-prompt-cancel')[0]).isDefaultPrevented()).toBe(false);
        expect(callback).not.toHaveBeenCalled();

        expect(enterOn(prompt.$wrapper.find('input[type="text"]')[0]).isDefaultPrevented()).toBe(true);
        expect(callback).toHaveBeenCalledOnce();
        expect(run).not.toHaveBeenCalled();
    });

    // E.g. the edit handlers of a file in the text, which come later
    describe("actions", () => {
        it("applies the dialog like OK, closes it and then runs the action", () => {
            const callback = vi.fn();
            const run = vi.fn(() => expect($('.ProseMirror-prompt')).toHaveLength(0));
            const prompt = openPrompt({title: 'Edit video', fields: {text: new TextField({label: 'Text', value: 'A'})}, callback});

            prompt.setActions([{label: 'Subtitles', icon: 'badge-cc', run}]);
            const $button = prompt.$wrapper.find('.ProseMirror-prompt-actions button');
            expect($button.text().trim()).toBe('Subtitles');
            expect($button.attr('type')).toBe('button');
            expect($button.find('i.ti-badge-cc').attr('aria-hidden')).toBe('true');
            $button.trigger('click');

            expect(callback).toHaveBeenCalledWith(expect.objectContaining({text: 'A'}));
            expect(run).toHaveBeenCalledOnce();
        });

        it("runs nothing while a field is invalid", () => {
            const run = vi.fn();
            const prompt = openPrompt({fields: {text: new TextField({label: 'Text', required: true})}, callback() {}});

            prompt.setActions([{label: 'Subtitles', run}]);
            prompt.$wrapper.find('.ProseMirror-prompt-actions button').trigger('click');

            expect(run).not.toHaveBeenCalled();
            expect($('.ProseMirror-prompt')).toHaveLength(1);
            prompt.close();
        });

        it("tells whether it is still open, for actions that come later", () => {
            const prompt = openPrompt({fields: {}, callback() {}});
            expect(prompt.isOpen()).toBe(true);

            prompt.close();
            expect(prompt.isOpen()).toBe(false);
        });
    });

    it("closes on Escape and gives the focus back", () => {
        const $opener = $('<button id="opener">').appendTo('body');
        $opener[0].focus();

        const prompt = open();
        prompt.$wrapper.find('input[type="text"]')[0].focus();
        keydown(prompt, 27);

        expect($('.ProseMirror-prompt').length).toBe(0);
        expect(document.activeElement).toBe($opener[0]);
    });

    it("marks a required field, and an empty one as invalid with its error until it is changed", () => {
        const prompt = openPrompt({
            title: 'Create a link',
            translate: (text) => ({'Required field': 'Pflichtfeld'}[text] || text),
            fields: {href: new TextField({label: 'Link', required: true})},
            callback() {},
        });
        const $input = prompt.$wrapper.find('input[type="text"]');
        expect($input.attr('aria-required')).toBe('true');

        prompt.submit();

        // Still open, the field invalid and described by the error, which stays
        expect($('.ProseMirror-prompt').length).toBe(1);
        expect($input.attr('aria-invalid')).toBe('true');
        const $error = $('#' + $input.attr('aria-describedby'));
        expect($error.text()).toBe('Pflichtfeld');
        expect($error.attr('role')).toBe('alert');
        expect(document.activeElement).toBe($input[0]);

        $input.val('https://humhub.com').trigger('input');
        expect($input.attr('aria-invalid')).toBeUndefined();
        expect($input.attr('aria-describedby')).toBeUndefined();
        expect($error[0].isConnected).toBe(false);
        prompt.close();
    });
});
