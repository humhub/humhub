import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import FilterBar, { TEXT_DEBOUNCE_MS } from '../../vue/FilterBar.vue';

await import('../../resources/js/humhub/humhub.url.js');

const filters = [
    { key: 'q', type: 'text', label: 'Search', placeholder: 'Name…' },
    { key: 'categoryId', type: 'select', label: 'Category', options: [{ value: '', label: 'All' }], optionsUrl: '/api/v2/cats' },
    { key: 'status', type: 'tags', multiple: true, label: 'Status', options: [{ value: '', label: 'All' }, { value: 'a', label: 'A' }, { value: 'b', label: 'B' }] },
    { key: 'mine', type: 'checkbox', label: 'Mine' },
    { key: 'id', type: 'text', hidden: true },
];
const values = () => ({ q: '', categoryId: '', status: [], mine: false, id: '' });

const mountBar = (modelValue = values(), options = {}) => mount(FilterBar, {
    props: { filters, modelValue, ...options.props },
    slots: options.slots,
});

const emitted = (wrapper) => (wrapper.emitted('update:modelValue') || []).map((args) => args[0]);

describe('FilterBar', () => {
    beforeEach(() => {
        window.history.replaceState(null, '', '/directory');
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve({ results: [{ id: 1, name: 'Tools', count: 3 }] }));
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('renders every visible filter and no hidden one', () => {
        const wrapper = mountBar();

        const search = wrapper.find('.search-field input[type="text"]');
        expect(search.attributes('placeholder')).toBe('Name…');
        expect(search.attributes('aria-label')).toBe('Search');
        expect(wrapper.find('.search-field .ti-search').exists()).toBe(true);
        expect(wrapper.find('.select-menu [aria-haspopup="listbox"]').exists()).toBe(true);
        // Named by its label and the shown "All" (FilterSelect)
        expect(wrapper.find('#filter-categoryId').attributes('aria-labelledby').split(' ')
            .map((id) => wrapper.find('#' + id).text()).join(' ')).toBe('Category All');
        expect(wrapper.findAll('[role="group"] button').map((b) => b.text())).toEqual(['All', 'A', 'B']);
        expect(wrapper.find('input[type="checkbox"]').exists()).toBe(true);
        expect(wrapper.find('#filter-id').exists()).toBe(false);
    });

    it('prefixes the control ids with idPrefix', () => {
        const wrapper = mountBar(values(), { props: { idPrefix: 'files-filter' } });

        expect(wrapper.find('#files-filter-categoryId').exists()).toBe(true);
    });

    it('takes a PHP-style array key as is for the URL, as a slug for ids and classes', async () => {
        window.history.replaceState(null, '', '/directory?fields%5Bcity%5D=Berlin');
        const arrayFilters = [{ key: 'fields[city]', type: 'select', label: 'City', options: [{ value: 'Berlin', label: 'Berlin' }, { value: 'Paris', label: 'Paris' }] }];
        const wrapper = mount(FilterBar, { props: { filters: arrayFilters, idPrefix: 'people-filter' }, attachTo: document.body });

        expect(emitted(wrapper)[0]).toEqual({ 'fields[city]': 'Berlin' });
        expect(wrapper.find('#people-filter-fields-city').text()).toBe('Berlin');
        expect(wrapper.find('.form-search-filter-fields-city').exists()).toBe(true);

        expect(wrapper.vm.setFilter('fields[city]', 'Paris')).toBe(true);
        await flushPromises();
        expect(new URLSearchParams(window.location.search).get('fields[city]')).toBe('Paris');
        wrapper.unmount();
    });

    it('loads remote options and disables the select meanwhile', async () => {
        const wrapper = mountBar();

        expect(wrapper.find('.select-menu-button').attributes('aria-disabled')).toBe('true');
        await flushPromises();
        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledWith('/api/v2/cats');
        expect(wrapper.find('.select-menu-button').attributes('aria-disabled')).toBeUndefined();
        // The static empty option is the placeholder ("all" state), not a listed option.
        expect(wrapper.find('.select-menu-button').text()).toBe('All');
        expect(wrapper.findAll('[role="option"]').map((o) => o.text())).toEqual(['Tools (3)']);
    });

    it('emits nothing on creation when the model already holds the initial values', () => {
        expect(emitted(mountBar())).toEqual([]);
    });

    it('emits the initial values at once: the defaults, completed from an empty model', () => {
        expect(emitted(mountBar({}))).toEqual([values()]);
    });

    it('starts from the values in the page URL and emits them on creation', () => {
        window.history.replaceState(null, '', '/directory?q=abc&status=a,b');
        const wrapper = mountBar();

        expect(emitted(wrapper)).toEqual([{ ...values(), q: 'abc', status: ['a', 'b'] }]);
        expect(wrapper.find('.search-field input').element.value).toBe('abc');
    });

    it('drops a URL value none of the static options offers, and emits without it', () => {
        window.history.replaceState(null, '', '/directory?q=abc&status=a,gone');
        const wrapper = mountBar();

        expect(emitted(wrapper)).toEqual([{ ...values(), q: 'abc', status: ['a'] }]);
    });

    it('drops a model value none of the static options offers, and emits without it', async () => {
        const wrapper = mountBar({ ...values(), status: ['gone'] });
        expect(emitted(wrapper)).toEqual([values()]);

        await wrapper.setProps({ modelValue: { ...values(), status: ['b', 'gone'] } });
        expect(emitted(wrapper).at(-1)).toEqual({ ...values(), status: ['b'] });
        expect(window.location.search).toBe('?status=b');

        // A select that loads its options knows no stale value.
        await wrapper.setProps({ modelValue: { ...values(), categoryId: '99' } });
        expect(emitted(wrapper)).toHaveLength(2);
    });

    it('neither reads nor writes the page URL without syncUrl', async () => {
        window.history.replaceState(null, '', '/directory?q=abc');
        const wrapper = mountBar(values(), { props: { syncUrl: false } });
        expect(emitted(wrapper)).toEqual([]);

        await wrapper.findAll('[role="group"] button')[1].trigger('click');
        expect(emitted(wrapper)).toEqual([{ ...values(), status: ['a'] }]);
        expect(window.location.search).toBe('?q=abc');
    });

    it('debounces typing, then emits the applied values and writes the URL', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
        const wrapper = mountBar();

        await wrapper.find('.search-field input').setValue('cal');
        expect(emitted(wrapper)).toEqual([]);
        expect(window.location.search).toBe('');
        vi.advanceTimersByTime(TEXT_DEBOUNCE_MS);

        expect(emitted(wrapper)).toEqual([{ ...values(), q: 'cal' }]);
        expect(window.location.search).toBe('?q=cal');
    });

    // A value edited back to what is already applied, before the debounce fires, must cancel
    // the pending timer rather than just skip scheduling a new one - otherwise the stale timer
    // still fires a redundant apply later for values that were never really "changed".
    it('emits nothing when a debounced value is edited back to the applied one', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
        const wrapper = mountBar();

        await wrapper.find('.search-field input').setValue('cal');
        await wrapper.find('.search-field input').setValue('');
        vi.advanceTimersByTime(TEXT_DEBOUNCE_MS);
        await flushPromises();

        expect(emitted(wrapper)).toEqual([]);
    });

    it('applies a tag at once and drops a hidden filter', async () => {
        window.history.replaceState(null, '', '/directory?id=calendar');
        const wrapper = mountBar();
        expect(emitted(wrapper)).toEqual([{ ...values(), id: 'calendar' }]);

        await wrapper.findAll('[role="group"] button')[1].trigger('click');
        await flushPromises();

        expect(emitted(wrapper).at(-1)).toEqual({ ...values(), status: ['a'] });
        expect(window.location.search).toBe('?status=a');
    });

    // jquery.pjax.modified.js keeps its own state object in `history.state` and compares its
    // `url` field against the current location on `popstate` - refreshing the address bar via
    // replaceState without refreshing that field would leave PJAX comparing against the filter
    // values from before this change. Any other field of that state is passed through as-is.
    it("refreshes a PJAX state's url instead of leaving it stale, keeping its other fields", async () => {
        window.history.replaceState({ id: 'abc', url: window.location.href, container: '#content' }, '', '/directory');
        const wrapper = mountBar();

        await wrapper.findAll('[role="group"] button')[1].trigger('click');
        await flushPromises();

        expect(window.history.state).toEqual({
            id: 'abc',
            container: '#content',
            url: `${window.location.origin}/directory?status=a`,
        });
    });

    it('passes a history state through unchanged when it carries no PJAX url', async () => {
        window.history.replaceState({ some: 'thing' }, '', '/directory');
        const wrapper = mountBar();

        await wrapper.findAll('[role="group"] button')[1].trigger('click');
        await flushPromises();

        expect(window.history.state).toEqual({ some: 'thing' });
    });

    it('emits a select choice and its clearing', async () => {
        const wrapper = mountBar({ ...values(), categoryId: '1' });
        await flushPromises();

        expect(wrapper.find('.select-menu-button').text()).toBe('Tools (3)');
        await wrapper.find('.select-menu-clear').trigger('click');
        await flushPromises();
        expect(emitted(wrapper)[0]).toEqual(values());

        await wrapper.setProps({ modelValue: values() });
        await wrapper.find('.select-menu-button').trigger('click');
        await wrapper.find('[role="option"]').trigger('click');
        await flushPromises();
        expect(emitted(wrapper)[1]).toEqual({ ...values(), categoryId: '1' });
    });

    it('toggles multiple tags and clears them with the empty option', async () => {
        const wrapper = mountBar({ ...values(), status: ['a'] });
        const buttons = wrapper.findAll('[role="group"] button');

        expect(buttons[1].classes()).toContain('active');
        await buttons[2].trigger('click');
        await flushPromises();
        expect(emitted(wrapper)[0].status).toEqual(['a', 'b']);
        await buttons[1].trigger('click');
        await flushPromises();
        expect(emitted(wrapper)[1].status).toEqual(['b']);
        await buttons[0].trigger('click');
        await flushPromises();
        expect(emitted(wrapper)[2].status).toEqual([]);
    });

    it('lets a slot replace one filter, its update applied like a change in the bar', async () => {
        const wrapper = mountBar(values(), {
            slots: { 'filter-mine': ({ value, update }) => h('em', { onClick: () => update(!value) }, `custom ${value}`) },
        });

        expect(wrapper.find('em').text()).toBe('custom false');
        expect(wrapper.find('input[type="checkbox"]').exists()).toBe(false);
        await wrapper.find('em').trigger('click');
        await flushPromises();
        expect(emitted(wrapper)).toEqual([{ ...values(), mine: true }]);
        expect(wrapper.find('em').text()).toBe('custom true');
    });

    it('offers a clear-all X while a visible filter differs from its default, and resets them', async () => {
        expect(mountBar().find('.filter-bar-clear').exists()).toBe(false);
        // A hidden filter set from outside (a link's context) does not count.
        expect(mountBar({ ...values(), id: 'calendar' }).find('.filter-bar-clear').exists()).toBe(false);

        const wrapper = mountBar({ ...values(), q: 'x', status: ['a'] });
        const clear = wrapper.find('.filter-bar-clear');
        expect(clear.attributes('aria-label')).toBe('Clear all filters');
        expect(clear.attributes('data-bs-toggle')).toBe('tooltip');
        expect(clear.attributes('data-bs-title')).toBe('Clear all filters');
        expect(clear.attributes('title')).toBeUndefined();
        expect(clear.attributes('data-filter-bar-keep')).toBeDefined();
        await clear.trigger('click');
        await flushPromises();

        expect(emitted(wrapper)).toEqual([values()]);
        expect(wrapper.find('.filter-bar-clear').exists()).toBe(false);
    });

    it('applies setFilter() like a change in the bar, and rejects an unknown key', async () => {
        const wrapper = mountBar();

        expect(wrapper.vm.setFilter('status', ['a'])).toBe(true);
        await flushPromises();
        expect(emitted(wrapper)).toEqual([{ ...values(), status: ['a'] }]);
        expect(window.location.search).toBe('?status=a');

        expect(wrapper.vm.setFilter('nope', 'x')).toBe(false);
        await flushPromises();
        expect(emitted(wrapper)).toHaveLength(1);

        expect(wrapper.vm.setFilter('status', ['b', 'gone'])).toBe(true);
        await flushPromises();
        expect(emitted(wrapper).at(-1)).toEqual({ ...values(), status: ['b'] });
    });

    it('applies a text filter set by setFilter() at once, cancelling a pending debounce', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
        const wrapper = mountBar();

        // Typing starts a debounce ...
        await wrapper.find('.search-field input[type="text"]').setValue('typ');
        await flushPromises();
        expect(emitted(wrapper)).toEqual([]);

        // ... which setFilter() replaces by applying at once, without waiting.
        expect(wrapper.vm.setFilter('q', 'Alpha')).toBe(true);
        await flushPromises();
        expect(emitted(wrapper)).toEqual([{ ...values(), q: 'Alpha' }]);
        expect(wrapper.find('.search-field input[type="text"]').element.value).toBe('Alpha');

        vi.advanceTimersByTime(TEXT_DEBOUNCE_MS);
        await flushPromises();
        expect(emitted(wrapper)).toHaveLength(1);

        // Typing afterwards is debounced again.
        await wrapper.find('.search-field input[type="text"]').setValue('Alphab');
        await flushPromises();
        expect(emitted(wrapper)).toHaveLength(1);
        vi.advanceTimersByTime(TEXT_DEBOUNCE_MS);
        await flushPromises();
        expect(emitted(wrapper).at(-1)).toEqual({ ...values(), q: 'Alphab' });
    });

    it('adopts a model changed from outside without emitting it back', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
        const wrapper = mountBar();

        // A pending debounce is dropped, it belongs to the values being replaced.
        await wrapper.find('.search-field input').setValue('typed');
        await wrapper.setProps({ modelValue: { ...values(), q: 'outside' } });
        vi.advanceTimersByTime(TEXT_DEBOUNCE_MS);
        await flushPromises();

        expect(emitted(wrapper)).toEqual([]);
        expect(wrapper.find('.search-field input').element.value).toBe('outside');
        expect(window.location.search).toBe('?q=outside');
    });

    it('keeps the search field and collapses the other filters behind a funnel toggle', async () => {
        const wrapper = mountBar();
        const items = wrapper.findAll('.filter-bar-item');

        expect(items[0].attributes('data-filter-bar-keep')).toBeDefined();
        expect(items.slice(1).every((item) => item.attributes('data-filter-bar-keep') === undefined)).toBe(true);

        // The toggle follows the kept search field.
        const toggle = wrapper.find('.filter-bar-toggle');
        expect(toggle.element.previousElementSibling).toBe(items[0].element);
        expect(toggle.attributes('aria-expanded')).toBe('false');
        expect(toggle.attributes('aria-controls')).toBe(wrapper.find('form').attributes('id'));
        expect(toggle.attributes('aria-label')).toBe('Show filters');

        // jsdom has no stylesheet, so the toggle counts as shown - the bar "collapses".
        await toggle.trigger('click');
        expect(wrapper.find('form').classes()).toContain('is-open');
        expect(toggle.attributes('aria-expanded')).toBe('true');
        expect(toggle.attributes('aria-label')).toBe('Hide filters');
        expect(toggle.attributes('data-bs-toggle')).toBe('tooltip');
        expect(toggle.attributes('data-bs-title')).toBe('Hide filters');
        expect(toggle.classes()).toContain('is-active');

        await toggle.trigger('click');
        expect(wrapper.find('form').classes()).not.toContain('is-open');
    });

    it('ignores the toggle while the bar does not collapse', async () => {
        const wrapper = mountBar();
        const toggle = wrapper.find('.filter-bar-toggle');
        toggle.element.style.display = 'none';

        await toggle.trigger('click');
        expect(wrapper.find('form').classes()).not.toContain('is-open');
    });

    it('renders no toggle when there is nothing to collapse', () => {
        const wrapper = mountBar({ q: '' }, { props: { filters: [filters[0]] } });

        expect(wrapper.find('.filter-bar-toggle').exists()).toBe(false);
    });

    it('reloads every filter with an optionsUrl through reloadOptions()', async () => {
        const wrapper = mountBar();
        await flushPromises();
        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);

        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve({ results: [{ id: 1, name: 'Tools', count: 5 }] }));
        wrapper.vm.reloadOptions();
        await wrapper.vm.$nextTick();
        expect(wrapper.find('.select-menu-button').attributes('aria-disabled')).toBe('true');
        await flushPromises();

        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledWith('/api/v2/cats');
        expect(wrapper.findAll('[role="option"]').map((o) => o.text())).toEqual(['Tools (5)']);
    });

    describe('filter types', () => {
        const vueModule = () => globalThis.humhub.modules.vue;

        // A module's filter type control: a button cycling through `open` / `done`.
        const StatusFilter = {
            props: { filter: Object, modelValue: String, inputId: String },
            emits: ['update:modelValue'],
            render() {
                return h('button', {
                    id: this.inputId,
                    type: 'button',
                    class: 'status-filter',
                    onClick: () => this.$emit('update:modelValue', this.modelValue === 'open' ? 'done' : 'open'),
                }, `${this.filter.label}: ${this.modelValue || 'any'}`);
            },
        };
        const typed = (type) => [filters[0], { key: 'state', type, label: 'State' }];
        const mountTyped = (type, options = {}) => mount(FilterBar, {
            props: { filters: typed(type), modelValue: { q: '', state: '' }, ...options.props },
            slots: options.slots,
            global: { components: { TestFilterBarStatus: StatusFilter } },
        });

        it('renders a registered type with its component, which gets the definition, value and id', async () => {
            vueModule().register('TestFilterBarStatus', StatusFilter);
            vueModule().registerFilterType('test.filterbar.status', 'TestFilterBarStatus');
            window.history.replaceState(null, '', '/directory?state=open');
            const wrapper = mountTyped('test.filterbar.status');

            const control = wrapper.find('.filter-bar-item-test\\.filterbar\\.status .status-filter');
            expect(control.text()).toBe('State: open');
            expect(control.attributes('id')).toBe('filter-state');

            await control.trigger('click');
            await flushPromises();
            expect(emitted(wrapper).at(-1)).toEqual({ q: '', state: 'done' });
            expect(window.location.search).toBe('?state=done');
            expect(wrapper.find('.status-filter').text()).toBe('State: done');
        });

        it('picks up a type registered after the bar mounted', async () => {
            const wrapper = mountTyped('test.filterbar.late');
            expect(wrapper.find('.status-filter').exists()).toBe(false);

            vueModule().register('TestFilterBarStatus', StatusFilter);
            vueModule().registerFilterType('test.filterbar.late', 'TestFilterBarStatus');
            await wrapper.vm.$nextTick();

            expect(wrapper.find('.status-filter').text()).toBe('State: any');
        });

        it('renders no cell for an unregistered type, but keeps its value in the URL and the model', async () => {
            globalThis.humhubStubs.logCalls.debug.length = 0;
            window.history.replaceState(null, '', '/directory?state=x');
            const wrapper = mountTyped('test.filterbar.unknown');

            expect(wrapper.findAll('.filter-bar-item')).toHaveLength(1);
            expect(emitted(wrapper)).toEqual([{ q: '', state: 'x' }]);
            expect(globalThis.humhubStubs.logCalls.debug.some((args) => String(args[0]).includes('test.filterbar.unknown'))).toBe(true);

            await wrapper.find('.search-field input').setValue('a');
            await wrapper.vm.setFilter('q', 'a');
            await flushPromises();
            expect(window.location.search).toBe('?state=x&q=a');
        });

        it('lets a filter-<key> slot take precedence over a registered type', () => {
            vueModule().register('TestFilterBarStatus', StatusFilter);
            vueModule().registerFilterType('test.filterbar.slotted', 'TestFilterBarStatus');
            const wrapper = mountTyped('test.filterbar.slotted', {
                slots: { 'filter-state': ({ value }) => h('em', `slot ${value}`) },
            });

            expect(wrapper.find('em').text()).toBe('slot');
            expect(wrapper.find('.status-filter').exists()).toBe(false);
        });
    });

    describe('panel', () => {
        const panelFilters = [
            { key: 'q', type: 'text', label: 'Search' },
            { key: 'sort', type: 'tags', default: 'name', options: [{ value: 'name', label: 'Name' }, { value: 'new', label: 'Newest' }] },
            { key: 'mine', type: 'checkbox', label: 'Mine', placement: 'panel' },
            { key: 'status', type: 'tags', multiple: true, label: 'Status', placement: 'panel', options: [{ value: 'a', label: 'A' }, { value: 'b', label: 'B' }] },
        ];
        const panelValues = () => ({ q: '', sort: 'name', mine: false, status: [] });
        const mountPanel = (modelValue = panelValues(), props = {}) => mount(FilterBar, {
            props: { filters: panelFilters, modelValue, ...props },
            attachTo: document.body,
        });

        it('renders the panel filters in a closed panel behind a "More filters" toggle that ends the row', () => {
            const wrapper = mountPanel();
            const panel = wrapper.find('.filter-bar-panel');
            const toggle = wrapper.find('.filter-bar-toggle-labeled');

            expect(panel.findAll('.filter-bar-item').map((item) => item.classes()).map((c) => c[1])).toEqual(['filter-bar-item-checkbox', 'filter-bar-item-tags']);
            expect(panel.attributes('role')).toBe('group');
            expect(panel.attributes('aria-label')).toBe('More filters');
            expect(wrapper.find('form').classes()).toContain('has-panel');
            expect(wrapper.find('form').classes()).not.toContain('is-panel-open');

            // One name, the visible label, and no tooltip, which would say something else (WCAG 2.5.3)
            expect(toggle.text()).toBe('More filters');
            expect(toggle.attributes('aria-controls')).toBe(panel.attributes('id'));
            expect(toggle.attributes('aria-expanded')).toBe('false');
            expect(toggle.attributes('aria-label')).toBeUndefined();
            expect(toggle.attributes('data-bs-toggle')).toBeUndefined();
            expect(toggle.attributes()).not.toHaveProperty('data-filter-bar-toggle');
            // The panel toggle ends the row, the funnel follows the kept search field as without a panel
            const row = [...wrapper.find('form').element.children].filter((el) => el.matches('.filter-bar-item, .btn'));
            expect(row.map((el) => (el.matches('.filter-bar-item-text') ? 'search' : el.matches('.filter-bar-toggle') ? 'funnel' : el.matches('.filter-bar-toggle-labeled') ? 'panel' : 'filter')))
                .toEqual(['search', 'funnel', 'filter', 'panel']);
            const funnel = wrapper.find('.filter-bar-toggle');
            expect(funnel.attributes('aria-controls')).toBe(wrapper.find('form').attributes('id'));
            expect(funnel.attributes('aria-label')).toBe('Show filters');
            wrapper.unmount();
        });

        it('labels the toggle "More filters" only beside other filters than the search field', () => {
            const label = (keys) => {
                const filters = panelFilters.filter((filter) => keys.includes(filter.key) || filter.placement === 'panel');
                const wrapper = mount(FilterBar, { props: { filters, modelValue: panelValues() }, attachTo: document.body });
                const labels = [wrapper.find('.filter-bar-toggle-labeled').text(), wrapper.find('.filter-bar-panel').attributes('aria-label')];
                wrapper.unmount();
                return labels;
            };
            expect(label(['q', 'sort'])).toEqual(['More filters', 'More filters']);
            expect(label(['q'])).toEqual(['Filters', 'Filters']);
            expect(label([])).toEqual(['Filters', 'Filters']);
        });

        it('opens and closes the panel with its toggle, apart from the folded bar', async () => {
            const wrapper = mountPanel();
            const toggle = wrapper.find('.filter-bar-toggle-labeled');

            await toggle.trigger('click');
            expect(wrapper.find('form').classes()).toContain('is-panel-open');
            expect(wrapper.find('form').classes()).not.toContain('is-open');
            expect(toggle.attributes('aria-expanded')).toBe('true');
            expect(toggle.classes()).toContain('is-active');

            await toggle.trigger('click');
            expect(wrapper.find('form').classes()).not.toContain('is-panel-open');
            wrapper.unmount();
        });

        it('opens the folded bar with the funnel, without the panel; closing the bar closes the panel too', async () => {
            const wrapper = mountPanel();
            const funnel = wrapper.find('.filter-bar-toggle');

            await funnel.trigger('click');
            expect(wrapper.find('form').classes()).toContain('is-open');
            expect(wrapper.find('form').classes()).not.toContain('is-panel-open');
            expect(funnel.attributes('aria-label')).toBe('Hide filters');

            await wrapper.find('.filter-bar-toggle-labeled').trigger('click');
            const checkbox = wrapper.find('.filter-bar-panel input[type="checkbox"]');
            checkbox.element.focus();

            await funnel.trigger('click');
            expect(wrapper.find('form').classes()).not.toContain('is-open');
            expect(wrapper.find('form').classes()).not.toContain('is-panel-open');
            expect(document.activeElement).toBe(funnel.element);
            wrapper.unmount();
        });

        it('counts the set panel filters on the panel toggle, and on the funnel while folded', async () => {
            const wrapper = mountPanel();
            expect(wrapper.find('.filter-bar-count').exists()).toBe(false);

            await wrapper.find('.filter-bar-panel input[type="checkbox"]').setValue(true);
            await wrapper.findAll('.filter-bar-panel [role="group"] button')[1].trigger('click');
            // A row filter does not count.
            await wrapper.find('.search-field input').setValue('x');

            const toggle = wrapper.find('.filter-bar-toggle-labeled');
            expect(toggle.find('.filter-bar-count').text()).toBe('2');
            expect(toggle.find('.visually-hidden').text()).toBe('2 active');

            // Folded: the funnel's badge, its one name with the count
            const funnel = wrapper.find('.filter-bar-toggle');
            expect(funnel.find('.filter-bar-count').text()).toBe('2');
            expect(funnel.attributes('aria-label')).toBe('Show filters, 2 active');
            expect(funnel.attributes('data-bs-title')).toBe('Show filters');
            // Open, the panel toggle shows it
            await funnel.trigger('click');
            expect(funnel.find('.filter-bar-count').exists()).toBe(false);
            expect(funnel.attributes('aria-label')).toBe('Hide filters');
            wrapper.unmount();
        });

        it('opens on load when a panel filter is set, but not for a set row filter', () => {
            window.history.replaceState(null, '', '/directory?mine=1');
            const fromUrl = mountPanel();
            expect(fromUrl.find('form').classes()).toEqual(expect.arrayContaining(['is-open', 'is-panel-open']));
            fromUrl.unmount();

            window.history.replaceState(null, '', '/directory');
            expect(mountPanel({ ...panelValues(), status: ['a'] }).find('form').classes()).toContain('is-panel-open');
            expect(mountPanel({ ...panelValues(), q: 'x', sort: 'new' }).find('form').classes()).not.toContain('is-panel-open');
        });

        it('clears the row and the panel filters with the clear X', async () => {
            const wrapper = mountPanel({ ...panelValues(), q: 'x', sort: 'new', mine: true, status: ['a'] });

            await wrapper.find('.filter-bar-clear').trigger('click');
            await flushPromises();

            expect(emitted(wrapper)).toEqual([panelValues()]);
            expect(wrapper.find('.filter-bar-count').exists()).toBe(false);
            wrapper.unmount();
        });

        it('closes the panel on Escape inside it and returns the focus to its toggle, the bar stays open', async () => {
            const wrapper = mountPanel({ ...panelValues(), mine: true });
            const checkbox = wrapper.find('.filter-bar-panel input[type="checkbox"]');
            checkbox.element.focus();

            await checkbox.trigger('keydown', { key: 'Escape' });

            expect(wrapper.find('form').classes()).not.toContain('is-panel-open');
            expect(wrapper.find('form').classes()).toContain('is-open');
            expect(document.activeElement).toBe(wrapper.find('.filter-bar-toggle-labeled').element);
            wrapper.unmount();
        });

        it('keeps the icon-only funnel toggle without a panel', () => {
            const wrapper = mountBar();

            expect(wrapper.find('.filter-bar-panel').exists()).toBe(false);
            expect(wrapper.find('.filter-bar-toggle').classes()).not.toContain('filter-bar-toggle-labeled');
            expect(wrapper.find('.filter-bar-toggle').attributes('aria-label')).toBe('Show filters');
        });
    });

    describe('fixed values', () => {
        it('emits fixed values with the others, but neither renders nor URL-syncs them', async () => {
            window.history.replaceState(null, '', '/directory?categoryId=9&spaceId=3');
            const wrapper = mountBar(values(), { props: { fixed: { categoryId: '4', spaceId: 5 } } });

            // A definition whose key is fixed is not rendered, nor read from the URL.
            expect(wrapper.find('#filter-categoryId').exists()).toBe(false);
            expect(emitted(wrapper)).toEqual([{ ...values(), categoryId: '4', spaceId: 5 }]);
            expect(wrapper.find('.filter-bar-clear').exists()).toBe(false);

            await wrapper.findAll('[role="group"] button')[1].trigger('click');
            await flushPromises();
            expect(emitted(wrapper).at(-1)).toEqual({ ...values(), status: ['a'], categoryId: '4', spaceId: 5 });
            // Foreign parameters are kept as they are; a fixed key is none of the bar's business.
            expect(window.location.search).toBe('?categoryId=9&spaceId=3&status=a');

            expect(wrapper.vm.setFilter('categoryId', '1')).toBe(false);
        });

        it('keeps fixed values when clearing all filters', async () => {
            const wrapper = mountBar({ ...values(), q: 'x' }, { props: { fixed: { spaceId: 5 } } });

            await wrapper.find('.filter-bar-clear').trigger('click');
            await flushPromises();

            expect(emitted(wrapper).at(-1)).toEqual({ ...values(), spaceId: 5 });
        });

        it('applies a changed fixed value at once', async () => {
            vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
            const wrapper = mountBar(values(), { props: { fixed: { spaceId: 5 } } });
            const initial = emitted(wrapper).length;

            await wrapper.setProps({ fixed: { spaceId: 6 } });
            await flushPromises();

            expect(emitted(wrapper)).toHaveLength(initial + 1);
            expect(emitted(wrapper).at(-1).spaceId).toBe(6);
            expect(window.location.search).toBe('');
        });

        it('resets a key removed from fixed to its filter default, or drops it when it is no filter', async () => {
            window.history.replaceState(null, '', '/directory');
            const wrapper = mountBar(values(), { props: { fixed: { categoryId: '4', spaceId: 5 } } });
            const initial = emitted(wrapper).length;

            await wrapper.setProps({ fixed: { spaceId: 5 } });
            await flushPromises();
            expect(emitted(wrapper)).toHaveLength(initial + 1);
            expect(emitted(wrapper).at(-1)).toEqual({ ...values(), spaceId: 5 });
            // The bar owns the filter now - rendered with its default, not the old fixed value.
            expect(wrapper.find('#filter-categoryId').exists()).toBe(true);
            expect(wrapper.find('.filter-bar-clear').exists()).toBe(false);
            expect(window.location.search).toBe('');

            await wrapper.setProps({ fixed: {} });
            await flushPromises();
            expect(emitted(wrapper)).toHaveLength(initial + 2);
            expect(emitted(wrapper).at(-1)).toEqual(values());
        });

        it('ignores a new fixed object with the same content and keeps a pending search debounced', async () => {
            vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
            const wrapper = mountBar(values(), { props: { fixed: { spaceId: 5, status: ['a'] } } });
            const initial = emitted(wrapper).length;

            await wrapper.find('.search-field input').setValue('ca');
            await wrapper.setProps({ fixed: { status: ['a'], spaceId: '5' } });
            await flushPromises();
            expect(emitted(wrapper)).toHaveLength(initial);

            vi.advanceTimersByTime(TEXT_DEBOUNCE_MS);
            expect(emitted(wrapper)).toHaveLength(initial + 1);
            expect(emitted(wrapper).at(-1).q).toBe('ca');
        });
    });
    describe('picker filters', () => {
        const pickerFilters = [
            { key: 'q', type: 'text', label: 'Search' },
            { key: 'tag', type: 'picker', multiple: true, label: 'Tags', optionsUrl: '/api/v2/user/tags' },
            { key: 'fields[city]', type: 'picker', label: 'City', optionsUrl: '/api/v2/user/field-values?field=city' },
            { key: 'level', type: 'picker', label: 'Level', options: [{ value: 'a', label: 'A' }, { value: 'b', label: 'B' }] },
        ];
        const mountPickers = (modelValue = {}) => mount(FilterBar, {
            props: { filters: pickerFilters, modelValue },
            attachTo: document.body,
        });

        it('renders a combobox per picker, which loads its own suggestions only when used', async () => {
            const wrapper = mountPickers();
            await flushPromises();

            expect(wrapper.findAll('input[role="combobox"]').map((input) => input.attributes('id'))).toEqual(['filter-tag', 'filter-fields-city', 'filter-level']);
            expect(wrapper.find('.filter-bar-item-picker').exists()).toBe(true);
            expect(globalThis.humhubStubs.client.get).not.toHaveBeenCalled();

            await wrapper.find('#filter-tag').trigger('focus');
            expect(globalThis.humhubStubs.client.get).toHaveBeenCalledWith('/api/v2/user/tags');
            wrapper.unmount();
        });

        it('reads multiple picker values repeated or comma-separated from the URL and writes them comma-separated', async () => {
            window.history.replaceState(null, '', '/directory?tag=php&tag=go,rust&fields%5Bcity%5D=Berlin');
            const wrapper = mountPickers();

            expect(emitted(wrapper)[0]).toEqual({ q: '', tag: ['php', 'go', 'rust'], 'fields[city]': 'Berlin', level: '' });
            expect(wrapper.findAll('.picker-chip-label').map((chip) => chip.text())).toEqual(['php', 'go', 'rust']);
            expect(wrapper.find('#filter-fields-city').element.value).toBe('Berlin');

            await wrapper.findAll('.picker-chip-remove')[0].trigger('click');
            expect(emitted(wrapper).at(-1).tag).toEqual(['go', 'rust']);
            expect(new URLSearchParams(window.location.search).get('tag')).toBe('go,rust');

            await wrapper.find('.select-menu-clear').trigger('click');
            expect(emitted(wrapper).at(-1).tag).toEqual([]);
            expect(new URLSearchParams(window.location.search).has('tag')).toBe(false);
            wrapper.unmount();
        });

        it('drops a URL value a picker with static options only cannot offer', () => {
            window.history.replaceState(null, '', '/directory?level=gone');
            const wrapper = mountPickers();

            expect(emitted(wrapper)).toEqual([{ q: '', tag: [], 'fields[city]': '', level: '' }]);
            expect(wrapper.find('#filter-level').element.value).toBe('');
            wrapper.unmount();
        });

        it('adds to a multiple filter through setFilter(key, value, { add: true })', async () => {
            window.history.replaceState(null, '', '/directory?tag=php');
            const wrapper = mountPickers();

            expect(wrapper.vm.setFilter('tag', ['go'], { add: true })).toBe(true);
            await flushPromises();
            expect(emitted(wrapper).at(-1).tag).toEqual(['php', 'go']);

            // Each value once.
            wrapper.vm.setFilter('tag', 'php', { add: true });
            await flushPromises();
            expect(emitted(wrapper).at(-1).tag).toEqual(['php', 'go']);
            expect(new URLSearchParams(window.location.search).get('tag')).toBe('php,go');

            // Without `add` the value replaces what the filter holds.
            wrapper.vm.setFilter('tag', ['rust']);
            await flushPromises();
            expect(emitted(wrapper).at(-1).tag).toEqual(['rust']);
            wrapper.unmount();
        });

        it('applies the typed text of a custom picker with Enter', async () => {
            const wrapper = mount(FilterBar, {
                props: { filters: [{ key: 'fields[city]', type: 'picker', custom: true, label: 'City', optionsUrl: '/api/v2/user/field-values?field=city' }] },
                attachTo: document.body,
            });
            const input = wrapper.find('#filter-fields-city');

            input.element.value = 'Ham';
            await input.trigger('input');
            await input.trigger('keydown', { key: 'Enter' });

            expect(emitted(wrapper).at(-1)).toEqual({ 'fields[city]': 'Ham' });
            expect(new URLSearchParams(window.location.search).get('fields[city]')).toBe('Ham');
            wrapper.unmount();
        });

        it('makes the pickers drop their suggestions on reloadOptions()', async () => {
            const wrapper = mountPickers();
            await wrapper.find('#filter-tag').trigger('focus');
            await flushPromises();
            expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);

            wrapper.vm.reloadOptions();
            await flushPromises();
            // Nothing loaded until the picker is used again.
            expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);
            await wrapper.find('#filter-tag').trigger('focus');
            expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(2);
            wrapper.unmount();
        });
    });

    describe('date range filters', () => {
        const periodFilters = [
            { key: 'q', type: 'text', label: 'Search' },
            { key: 'period', type: 'daterange', label: 'Period' },
        ];
        const mountPeriod = () => mount(FilterBar, { props: { filters: periodFilters }, attachTo: document.body });

        it('renders a labelled group of two labelled date fields', () => {
            const wrapper = mountPeriod();
            const group = wrapper.find('.filter-bar-item-daterange [role="group"]');

            expect(group.attributes('aria-label')).toBe('Period');
            expect(group.find('.filter-date-range-label').text()).toBe('Period');
            const inputs = group.findAll('input[type="date"]');
            expect(inputs.map((input) => input.attributes('id'))).toEqual(['filter-period', 'filter-period-to']);
            expect(inputs.map((input) => wrapper.find(`label[for="${input.attributes('id')}"]`).text())).toEqual(['From', 'To']);
            wrapper.unmount();
        });

        it('reads the range from the URL', () => {
            window.history.replaceState(null, '', '/directory?period=2026-01-01..2026-01-31');
            const wrapper = mountPeriod();

            expect(emitted(wrapper)[0]).toEqual({ q: '', period: '2026-01-01..2026-01-31' });
            const [from, to] = wrapper.findAll('input[type="date"]');
            expect(from.element.value).toBe('2026-01-01');
            expect(to.element.value).toBe('2026-01-31');
            wrapper.unmount();
        });

        it('applies a changed end at once, open ends included, and writes it to the URL', async () => {
            const wrapper = mountPeriod();
            const [from, to] = wrapper.findAll('input[type="date"]');

            await from.setValue('2026-03-01');
            expect(emitted(wrapper).at(-1)).toEqual({ q: '', period: '2026-03-01..' });
            expect(new URLSearchParams(window.location.search).get('period')).toBe('2026-03-01..');

            await to.setValue('2026-02-01');
            expect(emitted(wrapper).at(-1).period).toBe('2026-02-01..2026-03-01');

            await from.setValue('');
            expect(emitted(wrapper).at(-1).period).toBe('..2026-03-01');
            await to.setValue('');
            expect(emitted(wrapper).at(-1).period).toBe('');
            expect(window.location.search).toBe('');
            wrapper.unmount();
        });

        it('does not apply the year while it is typed (every digit is a change)', async () => {
            const wrapper = mountPeriod();
            const [from, to] = wrapper.findAll('input[type="date"]');
            await from.setValue('2026-03-01');
            const applied = emitted(wrapper).length;

            for (const typing of ['0002-04-01', '0020-04-01', '0202-04-01']) {
                await to.setValue(typing);
            }
            expect(emitted(wrapper)).toHaveLength(applied);

            await to.setValue('2026-04-01');
            expect(emitted(wrapper).at(-1).period).toBe('2026-03-01..2026-04-01');
            wrapper.unmount();
        });

        it('drops a malformed range from the URL', () => {
            window.history.replaceState(null, '', '/directory?period=yesterday');
            const wrapper = mountPeriod();

            expect(emitted(wrapper)[0]).toEqual({ q: '', period: '' });
            wrapper.unmount();
        });
    });
});
