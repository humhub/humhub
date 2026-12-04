import { beforeEach, describe, expect, it } from 'vitest';
import { Widget } from './support/legacyWidget.mjs';

// The field of a checkbox or radio list is a `<fieldset>` with a `<legend>` (ActiveField::renderLegend()): the widgets
// that work on the fieldsets of a form must not take it for one of their groups
globalThis.humhub.modules['ui.widget'] = { Widget };
await import('../../resources/js/humhub/humhub.util.js');
await import('../../resources/js/humhub/humhub.ui.form.js');
await import('../../resources/js/humhub/humhub.ui.form.elements.js');

const $ = globalThis.jQuery;
const listField = `
    <fieldset class="my-field field-profile-topics">
        <legend class="form-label">Topics</legend>
        <div id="profile-topics" class="is-invalid"><input type="checkbox" name="topics[]" value="a"></div>
    </fieldset>`;

describe('a checkbox or radio list among the fields', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
    });

    it('is not a tab of a tabbed form', () => {
        document.body.innerHTML = `
            <form>
                <fieldset><legend>General</legend>
                    <div class="mb-3"><input class="form-control" name="name"></div>
                    <div class="mb-3">${listField}</div>
                </fieldset>
                <fieldset><legend>About</legend><div class="mb-3"><input class="form-control" name="about"></div></fieldset>
            </form>`;
        const { TabbedForm } = globalThis.humhub.modules['ui.form'];

        const fieldSets = TabbedForm.prototype.getPreparedFieldSets.call({ $: $('form') });

        expect(Object.keys(fieldSets)).toEqual(['General', 'About']);
        expect(fieldSets.General.children('.mb-3').length).toBe(2);
        expect(document.querySelector('.field-profile-topics').style.display).toBe('');
    });

    it('does not get the open state of its collapsible group', () => {
        document.body.innerHTML = `
            <div class="form-collapsible-fields">
                <div class="accordion-item">
                    <div class="form-collapsible-fields-label collapsed"></div>
                    <fieldset id="group" class="accordion-collapse collapse"><div class="accordion-body">${listField}</div></fieldset>
                </div>
            </div>`;
        const { FormFieldsCollapsible } = globalThis.humhub.modules['ui.form.elements'];

        new FormFieldsCollapsible(document.querySelector('.form-collapsible-fields'));

        expect(document.getElementById('group').classList.contains('show')).toBe(true);
        expect(document.querySelector('.field-profile-topics').classList.contains('show')).toBe(false);
    });
});
