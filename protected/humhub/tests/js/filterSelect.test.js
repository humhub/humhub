import { afterEach, describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import FilterSelect from '../../vue/FilterSelect.vue';

await import('../../resources/js/humhub/humhub.url.js');
await import('../../resources/js/humhub/humhub.vue.js');

const options = [
    { value: '', label: 'All' },
    { value: 'installed', label: 'Installed' },
    { value: 'not-installed', label: 'Not Installed' },
    { value: 'update', label: 'Update Available' },
];

const mounted = [];
const mountSelect = (props = {}) => {
    const wrapper = mount(FilterSelect, {
        props: { options, placeholder: 'Status (All)', label: 'Status', ...props },
        attachTo: document.body,
    });
    mounted.push(wrapper);
    return wrapper;
};
const button = (wrapper) => wrapper.find('.select-menu-button');
const listbox = (wrapper) => wrapper.find('[role="listbox"]');
const key = (target, name) => target.trigger('keydown', { key: name });

describe('FilterSelect', () => {
    afterEach(() => {
        mounted.splice(0).forEach((wrapper) => wrapper.unmount());
    });

    it('shows the placeholder as the "all" state and lists the options without the empty one', () => {
        const wrapper = mountSelect();

        expect(button(wrapper).text()).toBe('Status (All)');
        expect(button(wrapper).attributes('aria-haspopup')).toBe('listbox');
        expect(button(wrapper).attributes('aria-expanded')).toBe('false');
        expect(button(wrapper).attributes('aria-label')).toBe('Status');
        expect(wrapper.findAll('[role="option"]').map((o) => o.text())).toEqual(['Installed', 'Not Installed', 'Update Available']);
        expect(wrapper.classes()).not.toContain('has-selection');
        expect(wrapper.find('.select-menu-clear').attributes('disabled')).toBeDefined();
    });

    it('falls back to the empty option\'s label as placeholder', () => {
        expect(button(mountSelect({ placeholder: '' })).text()).toBe('All');
    });

    it('is named by its label and the shown text where that does not contain the label', async () => {
        const name = (wrapper) => button(wrapper).attributes('aria-labelledby').split(' ')
            .map((id) => document.getElementById(id).textContent).join(' ');

        // "Status (All)" contains the label
        expect(button(mountSelect()).attributes('aria-labelledby')).toBeUndefined();
        expect(name(mountSelect({ placeholder: '' }))).toBe('Status All');
        // A word, not a part of one
        expect(name(mountSelect({ label: 'Tag', options: [{ value: 'mo', label: 'Montag' }], modelValue: 'mo' }))).toBe('Tag Montag');
        expect(name(mountSelect({ label: 'Rows per page', options: [{ value: '25', label: '25' }], modelValue: '25', clearable: false })))
            .toBe('Rows per page 25');

        const wrapper = mountSelect({ modelValue: 'installed' });
        expect(button(wrapper).attributes('aria-label')).toBeUndefined();
        expect(name(wrapper)).toBe('Status Installed');
        expect(listbox(wrapper).attributes('aria-label')).toBe('Status');

        await wrapper.setProps({ modelValue: '' });
        expect(button(wrapper).attributes('aria-label')).toBe('Status');
        expect(button(wrapper).attributes('aria-labelledby')).toBeUndefined();
    });

    it('falls back to its label as placeholder without a placeholder or an empty option', () => {
        const withoutEmpty = options.filter((option) => option.value !== '');
        const wrapper = mountSelect({ placeholder: '', options: withoutEmpty });

        expect(button(wrapper).text()).toBe('Status');
        expect(wrapper.classes()).not.toContain('has-selection');
    });

    it('opens on click, selects an option and closes, returning focus', async () => {
        const wrapper = mountSelect();

        await button(wrapper).trigger('click');
        expect(wrapper.classes()).toContain('is-open');
        expect(button(wrapper).attributes('aria-expanded')).toBe('true');
        expect(document.activeElement).toBe(listbox(wrapper).element);

        await wrapper.findAll('[role="option"]')[1].trigger('click');
        expect(wrapper.emitted('update:modelValue')).toEqual([['not-installed']]);
        expect(wrapper.classes()).not.toContain('is-open');
        expect(document.activeElement).toBe(button(wrapper).element);
    });

    it('shows the chosen label, marks it selected and clears to an empty value', async () => {
        const wrapper = mountSelect({ modelValue: 'installed' });

        expect(button(wrapper).text()).toBe('Installed');
        expect(wrapper.classes()).toContain('has-selection');
        expect(wrapper.find('[aria-selected="true"]').text()).toBe('Installed');

        const clear = wrapper.find('.select-menu-clear');
        expect(clear.attributes('disabled')).toBeUndefined();
        expect(clear.attributes('aria-label')).toBe('Clear selection');
        await clear.trigger('click');
        expect(wrapper.emitted('update:modelValue')).toEqual([['']]);
        expect(document.activeElement).toBe(button(wrapper).element);
    });

    it('shows a value that is not among the options as is', () => {
        expect(button(mountSelect({ modelValue: '42' })).text()).toBe('42');
    });

    it('jumps a page with PageDown and PageUp', async () => {
        const wrapper = mountSelect({ options: Array.from({ length: 25 }, (_, index) => ({ value: `o${index}`, label: `Option ${index}` })) });
        await key(button(wrapper), 'ArrowDown');
        await key(listbox(wrapper), 'Home');
        await key(listbox(wrapper), 'PageDown');
        expect(wrapper.find('.is-focused').text()).toContain('Option 10');
        await key(listbox(wrapper), 'PageUp');
        expect(wrapper.find('.is-focused').text()).toContain('Option 0');
    });

    it('supports the keyboard: open, move, choose, escape', async () => {
        const wrapper = mountSelect({ modelValue: 'installed' });

        await key(button(wrapper), 'ArrowDown');
        expect(wrapper.classes()).toContain('is-open');
        const options = () => wrapper.findAll('[role="option"]');
        // Opens on the selected option.
        expect(listbox(wrapper).attributes('aria-activedescendant')).toBe(options()[0].attributes('id'));

        await key(listbox(wrapper), 'ArrowDown');
        await key(listbox(wrapper), 'ArrowDown');
        await key(listbox(wrapper), 'ArrowDown'); // stays on the last one
        expect(listbox(wrapper).attributes('aria-activedescendant')).toBe(options()[2].attributes('id'));
        await key(listbox(wrapper), 'Home');
        expect(options()[0].classes()).toContain('is-focused');
        await key(listbox(wrapper), 'End');
        await key(listbox(wrapper), 'ArrowUp');
        expect(options()[1].classes()).toContain('is-focused');

        await key(listbox(wrapper), 'Enter');
        expect(wrapper.emitted('update:modelValue')).toEqual([['not-installed']]);
        expect(wrapper.classes()).not.toContain('is-open');
        expect(document.activeElement).toBe(button(wrapper).element);

        await key(button(wrapper), 'Enter');
        expect(wrapper.classes()).toContain('is-open');
        await key(listbox(wrapper), 'Escape');
        expect(wrapper.classes()).not.toContain('is-open');
        expect(document.activeElement).toBe(button(wrapper).element);
        expect(wrapper.emitted('update:modelValue')).toHaveLength(1);
    });

    it('jumps to an option by its first letter and does not re-emit the current value', async () => {
        const wrapper = mountSelect({ modelValue: 'installed' });

        await key(button(wrapper), ' ');
        await key(listbox(wrapper), 'u');
        expect(wrapper.findAll('[role="option"]')[2].classes()).toContain('is-focused');
        await key(listbox(wrapper), 'i');
        await key(listbox(wrapper), ' ');
        expect(wrapper.emitted('update:modelValue')).toBeUndefined();
    });

    it('closes on a click outside and on Tab, without taking focus', async () => {
        const wrapper = mountSelect();
        const outside = document.createElement('button');
        document.body.appendChild(outside);

        await button(wrapper).trigger('click');
        outside.dispatchEvent(new Event('pointerdown', { bubbles: true }));
        await wrapper.vm.$nextTick();
        expect(wrapper.classes()).not.toContain('is-open');

        await button(wrapper).trigger('click');
        await key(listbox(wrapper), 'Tab');
        expect(wrapper.classes()).not.toContain('is-open');
        outside.remove();
    });

    it('is disabled while loading, with a spinner instead of the chevron', async () => {
        const wrapper = mountSelect({ loading: true });

        expect(button(wrapper).attributes('aria-disabled')).toBe('true');
        expect(button(wrapper).element.disabled).toBe(false);
        expect(button(wrapper).attributes('aria-busy')).toBe('true');
        expect(wrapper.find('.select-menu-spinner').exists()).toBe(true);
        expect(wrapper.find('.select-menu-chevron').exists()).toBe(false);
        await button(wrapper).trigger('click');
        expect(wrapper.classes()).not.toContain('is-open');

        await wrapper.setProps({ loading: false });
        expect(button(wrapper).attributes('aria-disabled')).toBeUndefined();
        // Points down while closed, like a form select: the open state turns it up
        expect(wrapper.find('.select-menu-chevron').classes()).toContain('ti-chevron-down');
    });

    it('stays in the Tab order while disabled, and neither opens nor changes', async () => {
        const wrapper = mountSelect({ disabled: true, modelValue: 'installed' });
        button(wrapper).element.focus();
        expect(document.activeElement).toBe(button(wrapper).element);

        await key(button(wrapper), 'Enter');
        await key(button(wrapper), 'ArrowDown');
        await button(wrapper).trigger('click');
        expect(wrapper.classes()).not.toContain('is-open');
        // Whatever path still calls them: nothing changes
        wrapper.vm.select(options[2]);
        wrapper.vm.clear();
        expect(wrapper.emitted('update:modelValue')).toBeUndefined();
    });

    it('closes when it becomes disabled while open', async () => {
        const wrapper = mountSelect();

        await button(wrapper).trigger('click');
        await wrapper.setProps({ disabled: true });
        expect(wrapper.classes()).not.toContain('is-open');
    });

    it('uses the given id for the toggle button', () => {
        expect(button(mountSelect({ id: 'status-filter' })).attributes('id')).toBe('status-filter');
    });
});
