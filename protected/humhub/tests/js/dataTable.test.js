import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { config, flushPromises, mount } from '@vue/test-utils';
import DataTable from '../../vue/DataTable.vue';

await import('../../resources/js/humhub/humhub.url.js');

// `v-additions` is registered by the island runtime on the real app (see dropdownMenu.test.js);
// as there, an update with a value applies the additions again only when the value changed.
config.global.directives = {
    ...config.global.directives,
    additions: {
        mounted(el) {
            globalThis.humhubStubs.additions.applyTo(jQuery(el));
        },
        updated(el, binding) {
            if (binding.value === undefined || binding.value !== binding.oldValue) {
                globalThis.humhubStubs.additions.applyTo(jQuery(el));
            }
        },
    },
};

const columns = [
    { key: 'name', type: 'main', label: 'Name', priority: 1, sort: 'name' },
    { key: 'groups', type: 'badge', label: 'Groups', priority: 2, filter: 'group' },
    { key: 'lastLogin', type: 'date', label: 'Last login', priority: 1, sort: 'lastLogin' },
    { key: 'createdAt', type: 'date', label: 'Registered', priority: 3 },
];
const actions = [
    { id: 'edit', label: 'Edit', kind: 'link', icon: 'pencil' },
    { id: 'disable', label: 'Disable', kind: 'request', confirm: 'Disable this user?' },
    { id: 'impersonate', label: 'Impersonate', kind: 'post' },
    { id: 'delete', label: 'Delete', kind: 'link', destructive: true },
];
const filters = [
    { key: 'q', type: 'text', label: 'Search' },
    { key: 'group', type: 'select', label: 'Group', options: [{ value: '1', label: 'Admins' }, { value: '2', label: 'Users' }] },
];
const row = (id, name, extra = {}) => ({
    id,
    cells: {
        name: { text: name, subtitle: `${name.toLowerCase()}@example.com`, image: '/img.png', url: `/u/${id}` },
        groups: [{ text: 'Admins', value: '1' }],
        lastLogin: { value: '2026-10-25T10:00:00+00:00', text: 'Oct 25, 2026', title: 'Oct 25, 2026, 10:00' },
        createdAt: { value: '2026-01-01T10:00:00+00:00', text: 'Jan 1, 2026', title: 'Jan 1, 2026, 10:00' },
    },
    actions: [
        { id: 'edit', url: `/admin/user/edit?id=${id}` },
        { id: 'disable', url: `/api/v2/admin/user/${id}/disable` },
        { id: 'impersonate', url: `/admin/user/impersonate?id=${id}` },
        { id: 'delete', url: `/admin/user/delete?id=${id}` },
    ],
    ...extra,
});
// New row objects in every answer, as parsed from the server's JSON
const envelope = (results, extra = {}) => ({ results: JSON.parse(JSON.stringify(results)), total: results.length, page: 1, pageSize: 25, pages: 1, ...extra });
const params = (url) => new URL(url, 'http://localhost').searchParams;
const lastRequest = () => params(globalThis.humhubStubs.client.get.mock.calls.at(-1)[0]);

const mountTable = (props = {}, options = {}) => mount(DataTable, {
    attachTo: document.body,
    props: {
        tableId: 'users',
        label: 'Users',
        url: '/api/v2/admin/user',
        columns,
        actions,
        filters,
        labels: { one: '{count} user', other: '{count} users', range: '{from}–{to} of {total} users' },
        ...props,
    },
    ...options,
});

let wrapper;

describe('DataTable', () => {
    beforeEach(() => {
        window.history.replaceState(null, '', '/admin/user/list');
        window.localStorage.clear();
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([row(1, 'Emma'), row(2, 'Noah')])));
        globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({}));
        globalThis.humhubStubs.modal.confirm = vi.fn(() => Promise.resolve(true));
    });

    afterEach(() => {
        wrapper?.unmount();
        wrapper = undefined;
    });

    it('loads the first page and renders the typed cells', async () => {
        wrapper = mountTable();
        expect(wrapper.findAll('.data-table-skeleton')).toHaveLength(5);
        await flushPromises();

        const query = lastRequest();
        expect(query.get('page')).toBe('1');
        expect(query.get('pageSize')).toBe('25');
        expect(query.has('sort')).toBe(false);

        const first = wrapper.find('tr[data-id="1"]');
        expect(first.find('th[scope="row"] .data-table-main-name').text()).toBe('Emma');
        expect(first.find('.data-table-main-name').attributes('href')).toBe('/u/1');
        expect(first.find('.data-table-main-subtitle').text()).toBe('emma@example.com');
        expect(first.find('button.badge').text()).toBe('Admins');
        expect(first.find('time').attributes('datetime')).toBe('2026-10-25T10:00:00+00:00');
        expect(first.find('time').attributes('title')).toBe('Oct 25, 2026, 10:00');
        expect(wrapper.find('.data-table-count').text()).toBe('2 users');
    });

    it('gives the name, the subtitle and a text cell the overflow tooltip, a text with a title of its own keeps it', async () => {
        const textColumns = [...columns, { key: 'city', type: 'text', label: 'City', priority: 1 }, { key: 'user', type: 'text', label: 'User', priority: 1 }];
        const withTexts = (id, name, extra) => {
            const r = row(id, name);
            r.cells.city = { text: 'Llanfairpwllgwyngyll' };
            r.cells.user = { text: 'Emma Smith', title: 'emma' };
            r.cells.name = { ...r.cells.name, ...extra };
            return r;
        };
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([withTexts(1, 'Emma', {}), withTexts(2, 'Noah', { url: undefined })])));
        wrapper = mountTable({ columns: textColumns });
        await flushPromises();

        const linked = wrapper.find('tr[data-id="1"]');
        expect(linked.find('a.data-table-main-name').attributes('data-tooltip')).toBe('overflow');
        expect(linked.find('.data-table-main-subtitle').attributes('data-tooltip')).toBe('overflow');
        expect(wrapper.find('tr[data-id="2"] span.data-table-main-name').attributes('data-tooltip')).toBe('overflow');

        const city = linked.find('.data-table-text');
        expect(city.text()).toBe('Llanfairpwllgwyngyll');
        expect(city.attributes('data-tooltip')).toBe('overflow');
        expect(city.attributes('title')).toBeUndefined();

        const user = linked.findAll('td').find((td) => td.text() === 'Emma Smith').find('span');
        expect(user.attributes('title')).toBe('emma');
        expect(user.attributes('data-tooltip')).toBeUndefined();
    });

    it('gives a number with a tooltip core\'s tooltip on a tab stop, its text also for assistive technology', async () => {
        const numberColumns = [...columns, { key: 'managers', type: 'number', label: 'Managers', priority: 1 }];
        const withManagers = (id, name, cell) => ({ ...row(id, name), cells: { ...row(id, name).cells, managers: cell } });
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([
            withManagers(1, 'Emma', { text: '5', tooltip: 'Sara Schuster, Max Mustermann, Anna Becker and 2 more' }),
            withManagers(2, 'Noah', { text: '0' }),
        ])));
        wrapper = mountTable({ columns: numberColumns });
        await flushPromises();

        const count = wrapper.find('tr[data-id="1"] .data-table-has-tooltip');
        expect(count.attributes('tabindex')).toBe('0');
        expect(count.attributes('data-bs-toggle')).toBe('tooltip');
        expect(count.attributes('data-bs-title')).toBe('Sara Schuster, Max Mustermann, Anna Becker and 2 more');
        expect(count.find('.visually-hidden').text()).toBe(': Sara Schuster, Max Mustermann, Anna Becker and 2 more');
        expect(wrapper.find('tr[data-id="2"] .data-table-has-tooltip').exists()).toBe(false);
    });

    it('shows an icon on the record\'s colour, or the initials, where the main cell has no image', async () => {
        const withName = (id, name) => {
            const r = row(id, 'x');
            r.cells.name = name;
            return r;
        };
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([
            withName(1, { text: 'Bugs', icon: 'bug', color: '#d32f2f' }),
            withName(2, { text: 'Notes', icon: 'notes' }),
            withName(3, { text: 'Team', initials: 'T', color: '#123456' }),
        ])));
        wrapper = mountTable();
        await flushPromises();

        const icon = wrapper.find('tr[data-id="1"] .data-table-main-icon');
        expect(icon.find('i').classes()).toEqual(['ti', 'ti-bug']);
        expect(icon.classes()).toContain('has-color');
        expect(icon.attributes('style')).toContain('background-color');
        expect(wrapper.find('tr[data-id="2"] .data-table-main-icon').classes()).not.toContain('has-color');
        expect(wrapper.find('tr[data-id="3"] .data-table-main-icon').exists()).toBe(false);
        expect(wrapper.find('tr[data-id="3"] .data-table-main-initials').text()).toBe('T');
    });

    it('writes on the record\'s colour in white or black, whichever is readable', async () => {
        const withName = (id, name) => {
            const r = row(id, 'x');
            r.cells.name = name;
            return r;
        };
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([
            withName(1, { text: 'Team', initials: 'T', color: '#123456' }),
            withName(2, { text: 'Teal', initials: 'T', color: '#028c8e' }),
            withName(3, { text: 'Bugs', icon: 'bug', color: '#028c8e' }),
        ])));
        wrapper = mountTable();
        await flushPromises();

        expect(wrapper.find('tr[data-id="1"] .data-table-main-initials').attributes('style')).toMatch(/(^|; )color: rgb\(255, 255, 255\)/);
        expect(wrapper.find('tr[data-id="2"] .data-table-main-initials').attributes('style')).toMatch(/(^|; )color: rgb\(0, 0, 0\)/);
        expect(wrapper.find('tr[data-id="3"] .data-table-main-icon').attributes('style')).toMatch(/(^|; )color: rgb\(0, 0, 0\)/);
    });

    it('sorts by a column: ascending, descending, then the default order, back on page 1', async () => {
        wrapper = mountTable();
        await flushPromises();
        const header = () => wrapper.findAll('th')[0];

        expect(header().attributes('aria-sort')).toBe('none');
        await header().find('.data-table-sort').trigger('click');
        await flushPromises();
        expect(lastRequest().get('sort')).toBe('name');
        expect(lastRequest().get('page')).toBe('1');
        expect(header().attributes('aria-sort')).toBe('ascending');

        await header().find('.data-table-sort').trigger('click');
        await flushPromises();
        expect(lastRequest().get('sort')).toBe('-name');
        expect(header().attributes('aria-sort')).toBe('descending');

        await header().find('.data-table-sort').trigger('click');
        await flushPromises();
        expect(lastRequest().has('sort')).toBe(false);
        expect(header().attributes('aria-sort')).toBe('none');
        // A column without `sort` has no button and no aria-sort.
        expect(wrapper.findAll('th')[1].find('.data-table-sort').exists()).toBe(false);
        expect(wrapper.findAll('th')[1].attributes('aria-sort')).toBeUndefined();
    });

    it('renders a tone as the pale badge of that tone, and neutral as the plain badge', async () => {
        const groups = [{ text: 'Active', tone: 'success' }, { text: 'Disabled', tone: 'neutral' }, { text: 'Sales' }];
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([row(1, 'Emma', {
            cells: { ...row(1, 'Emma').cells, groups },
        })])));
        wrapper = mountTable({ columns: columns.map((column) => (column.key === 'groups' ? { ...column, filter: undefined } : column)) });
        await flushPromises();

        const badges = wrapper.findAll('tr[data-id="1"] .data-table-badges .badge');
        expect(badges.map((badge) => badge.text())).toEqual(['Active', 'Disabled', 'Sales']);
        expect(badges.map((badge) => badge.classes())).toEqual([['badge', 'badge-success'], ['badge'], ['badge']]);
    });

    it('sets the column filter when a badge is pressed', async () => {
        wrapper = mountTable();
        await flushPromises();

        await wrapper.find('tr[data-id="1"] button.badge').trigger('click');
        await flushPromises();

        expect(lastRequest().get('group')).toBe('1');
        expect(window.location.search).toBe('?group=1');
    });

    it('shows the filters of the chosen columns, and resets the filter of a column that goes', async () => {
        globalThis.humhubStubs.client.ajax = vi.fn(() => Promise.resolve({}));
        const filterKeys = () => wrapper.findAll('.filter-bar [data-filter-key], .filter-bar input, .filter-bar .select-menu-button')
            .map((element) => element.attributes('aria-label') || element.attributes('placeholder'));
        const withHidden = columns.map((column) => (column.key === 'createdAt' ? { ...column, visible: false } : column));
        wrapper = mountTable({ columns: withHidden, columnChoice: ['lastLogin'] });
        await flushPromises();
        // Search has no column; the group filter belongs to the hidden groups column.
        expect(filterKeys()).toEqual(['Search']);

        wrapper.unmount();
        wrapper = mountTable({ columns: withHidden, columnsUrl: '/api/v2/account/table/users' });
        await flushPromises();
        expect(filterKeys()).toEqual(['Search', 'Group']);
        await wrapper.find('tr[data-id="1"] button.badge').trigger('click');
        await flushPromises();
        expect(lastRequest().get('group')).toBe('1');

        await wrapper.find('.data-table-columns-toggle').trigger('click');
        await flushPromises();
        [...document.querySelectorAll('.data-table-columns-option')]
            .find((option) => option.textContent.trim() === 'Groups').querySelector('input').click();
        await flushPromises();
        document.querySelector('.data-table-columns-save').click();
        await flushPromises();

        expect(filterKeys()).toEqual(['Search']);
        expect(lastRequest().get('group')).toBeNull();
    });

    it('sits inside another card when embedded, with an h3 title', async () => {
        wrapper = mountTable({ embedded: true, title: 'Members' });
        await flushPromises();
        const root = wrapper.find('.data-table');
        expect(root.classes()).toContain('data-table-embedded');
        expect(root.classes()).not.toContain('card');
        expect(wrapper.find('h3.card-title').text()).toBe('Members');
    });

    it('shows a back arrow before the title of a sub-page', async () => {
        wrapper = mountTable({ title: 'Pending registrations', backUrl: '/admin/user', backLabel: 'Back to user overview' });
        await flushPromises();
        const back = wrapper.find('.card-header .card-back');
        expect(back.attributes('href')).toBe('/admin/user');
        expect(back.attributes('aria-label')).toBe('Back to user overview');
    });

    it('offers no columns chooser with nothing to choose, and shows the default columns', async () => {
        wrapper = mountTable({ columnChoice: ['lastLogin'] });
        await flushPromises();
        expect(wrapper.find('.data-table-columns-toggle').exists()).toBe(false);
        expect(wrapper.findAll('thead th').map((th) => th.text())).toEqual(expect.arrayContaining(['Groups', 'Last login', 'Registered']));
    });

    it('gives narrow columns a fixed width and the main column the rest', async () => {
        const narrow = [columns[0], { ...columns[2], narrow: true }];
        wrapper = mountTable({ columns: narrow });
        await flushPromises();
        const cols = wrapper.findAll('colgroup col');
        expect(cols[0].attributes('style')).toBeUndefined();
        expect(cols[1].classes()).toContain('data-table-col-narrow');
    });

    it('shows an empty state, with "Clear filters" while filters are set', async () => {
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([])));
        wrapper = mountTable();
        await flushPromises();

        expect(wrapper.find('.data-table-message').text()).toContain('No results found!');
        expect(wrapper.find('.data-table-message button').exists()).toBe(false);
        expect(wrapper.find('.data-table-footer').exists()).toBe(false);

        window.history.replaceState(null, '', '/admin/user/list?group=2');
        wrapper.unmount();
        wrapper = mountTable();
        await flushPromises();
        const clear = wrapper.find('.data-table-message button');
        expect(clear.text()).toBe('Clear filters');
        await clear.trigger('click');
        await flushPromises();
        expect(lastRequest().has('group')).toBe(false);
    });

    it('shows the table\'s own empty text while no filter is set', async () => {
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([])));
        wrapper = mountTable({ emptyText: 'So far, no one has answered' });
        await flushPromises();

        expect(wrapper.find('.data-table-message [role="status"]').text()).toBe('So far, no one has answered');
        expect(wrapper.find('.data-table-message button').exists()).toBe(false);

        // Filters set: nothing matched them
        window.history.replaceState(null, '', '/admin/user/list?group=2');
        wrapper.unmount();
        wrapper = mountTable({ emptyText: 'So far, no one has answered' });
        await flushPromises();
        expect(wrapper.find('.data-table-message [role="status"]').text()).toBe('No results found!');
        expect(wrapper.find('.data-table-message button').text()).toBe('Clear filters');

        await wrapper.find('.data-table-message button').trigger('click');
        await flushPromises();
        expect(wrapper.find('.data-table-message [role="status"]').text()).toBe('So far, no one has answered');
    });

    describe('in a dialog', () => {
        let dialog;

        // The island's element inside a `.modal`, as `runtime/mount.js` provides it
        const mountInDialog = () => {
            dialog = document.createElement('div');
            dialog.className = 'modal';
            const element = document.createElement('data-table');
            dialog.appendChild(element);
            document.body.appendChild(dialog);
            return mount(DataTable, {
                attachTo: element,
                global: { provide: { islandElement: element } },
                props: { tableId: 'answers', label: 'Answers', url: '/api/v2/survey/4/answer-table', columns, actions, filters },
            });
        };

        afterEach(() => {
            dialog?.remove();
        });

        it('neither reads the filters from the page address nor writes them to it', async () => {
            window.history.replaceState(null, '', '/s/space/survey/show?id=4&group=2');
            wrapper = mountInDialog();
            await flushPromises();
            expect(lastRequest().has('group')).toBe(false);

            await wrapper.find('tr[data-id="1"] button.badge').trigger('click');
            await flushPromises();
            expect(lastRequest().get('group')).toBe('1');
            expect(window.location.search).toBe('?id=4&group=2');
        });

        it('pages and changes the rows per page without touching the page address', async () => {
            window.history.replaceState(null, '', '/s/space/survey/show?id=4');
            globalThis.humhubStubs.client.get = vi.fn((url) => {
                const page = Number(params(url).get('page'));
                return Promise.resolve(envelope([row(page, `User ${page}`)], { total: 30, page, pages: 2 }));
            });
            wrapper = mountInDialog();
            await flushPromises();

            await wrapper.findAll('.pagination button').at(-1).trigger('click');
            await flushPromises();
            expect(lastRequest().get('page')).toBe('2');
            expect(wrapper.find('tr[data-id="2"]').exists()).toBe(true);

            const pageSize = wrapper.find('.data-table-page-size');
            await pageSize.find('.select-menu-button').trigger('click');
            await pageSize.findAll('.select-menu-option').find((option) => option.text() === '50').trigger('click');
            await flushPromises();
            expect(lastRequest().get('pageSize')).toBe('50');
            expect(lastRequest().get('page')).toBe('1');
            expect(window.location.search).toBe('?id=4');
        });
    });

    it('replaces the rows with an error and retries', async () => {
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.reject({ message: 'Boom' }));
        wrapper = mountTable();
        await flushPromises();

        expect(wrapper.find('.data-table-message [role="alert"]').text()).toBe('Boom');
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([row(1, 'Emma')])));
        await wrapper.find('.data-table-message button').trigger('click');
        await flushPromises();
        expect(wrapper.findAll('tr[data-id]')).toHaveLength(1);
    });

    it('pages with at most five slots and counts the range', async () => {
        globalThis.humhubStubs.client.get = vi.fn((url) => {
            const page = Number(params(url).get('page'));
            return Promise.resolve(envelope([row(page, `User ${page}`)], { total: 300, page, pages: 12 }));
        });
        wrapper = mountTable();
        await flushPromises();
        const slots = () => wrapper.findAll('.pagination .page-item').slice(1, -1).map((item) => item.text());

        expect(wrapper.find('.data-table-count').text()).toBe('1–25 of 300 users');
        expect(slots()).toEqual(['1', '2', '3', '…', '12']);
        expect(wrapper.find('.pagination [aria-current="page"]').text()).toBe('1');
        expect(wrapper.find('.pagination .page-item').classes()).toContain('invisible');

        await wrapper.findAll('.pagination button').find((button) => button.text() === '3').trigger('click');
        await flushPromises();
        expect(lastRequest().get('page')).toBe('3');
        await wrapper.findAll('.pagination button').at(-1).trigger('click');
        await flushPromises();
        expect(lastRequest().get('page')).toBe('4');
        expect(slots()).toEqual(['1', '…', '4', '…', '12']);
        expect(wrapper.find('.data-table-count').text()).toBe('76–100 of 300 users');

        await wrapper.findAll('.pagination button').find((button) => button.text() === '12').trigger('click');
        await flushPromises();
        expect(slots()).toEqual(['1', '…', '10', '11', '12']);
    });

    it('moves the focus from "Next" or "Previous" to the current page when it hides at the end', async () => {
        globalThis.humhubStubs.client.get = vi.fn((url) => {
            const page = Number(params(url).get('page'));
            return Promise.resolve(envelope([row(page, `User ${page}`)], { total: 50, page, pages: 2 }));
        });
        wrapper = mountTable();
        await flushPromises();
        const current = () => wrapper.find('.pagination [aria-current="page"]').element;

        const next = wrapper.findAll('.pagination button').at(-1);
        next.element.focus();
        await next.trigger('click');
        await flushPromises();
        expect(wrapper.findAll('.pagination .page-item').at(-1).classes()).toContain('invisible');
        expect(current().textContent).toBe('2');
        expect(document.activeElement).toBe(current());

        const previous = wrapper.findAll('.pagination button').at(0);
        previous.element.focus();
        await previous.trigger('click');
        await flushPromises();
        expect(document.activeElement).toBe(current());
        expect(current().textContent).toBe('1');

        // A page button keeps it
        const second = wrapper.findAll('.pagination button').find((button) => button.text() === '2');
        second.element.focus();
        await second.trigger('click');
        await flushPromises();
        expect(document.activeElement).toBe(second.element);
    });

    it('hides the rows per page while all rows fit on the smallest page', async () => {
        wrapper = mountTable();
        await flushPromises();
        expect(wrapper.find('.data-table-page-size').exists()).toBe(false);
    });

    it('remembers the rows per page and starts again on page 1', async () => {
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([row(1, 'Emma')], { total: 30, pages: 2 })));
        wrapper = mountTable();
        await flushPromises();

        // A select menu without clear X, opening upwards
        const pageSize = wrapper.find('.data-table-page-size');
        expect(pageSize.classes()).toEqual(expect.arrayContaining(['select-menu', 'is-required', 'is-drop-up']));
        expect(pageSize.find('.select-menu-clear').exists()).toBe(false);
        await pageSize.find('.select-menu-button').trigger('click');
        await pageSize.findAll('.select-menu-option').find((option) => option.text() === '50').trigger('click');
        await flushPromises();
        expect(lastRequest().get('pageSize')).toBe('50');
        expect(lastRequest().get('page')).toBe('1');
        expect(window.localStorage.getItem('humhub.dataTable.users.pageSize')).toBe('50');

        wrapper.unmount();
        wrapper = mountTable();
        await flushPromises();
        expect(lastRequest().get('pageSize')).toBe('50');
    });

    it('offers the row actions in a menu, a single one too, the destructive ones last in red', async () => {
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([
            row(1, 'Emma'),
            row(2, 'Noah', { actions: [{ id: 'edit', url: '/admin/user/edit?id=2' }] }),
            row(3, 'Mia', { actions: [] }),
        ])));
        wrapper = mountTable();
        await flushPromises();

        const items = wrapper.findAll('tr[data-id="1"] .dropdown-item');
        expect(items.map((item) => item.text())).toEqual(['Edit', 'Disable', 'Impersonate', 'Delete']);
        expect(items.at(-1).classes()).toContain('dropdown-item-danger');
        expect(wrapper.find('tr[data-id="1"] .dropdown-divider').exists()).toBe(true);
        expect(wrapper.find('tr[data-id="1"] [data-bs-toggle="dropdown"]').attributes('aria-label')).toBe('More actions for Emma');

        const single = wrapper.findAll('tr[data-id="2"] .dropdown-item');
        expect(single.map((item) => item.text())).toEqual(['Edit']);
        expect(single[0].attributes('href')).toBe('/admin/user/edit?id=2');

        expect(wrapper.find('tr[data-id="3"] .data-table-col-actions').text()).toBe('');
    });

    it('shows the entries a module registers for the row menu, also on a row without actions', async () => {
        globalThis.humhub.modules.vue.registerMenuEntry('users.row', {
            id: 'message',
            label: 'Send message',
            sortOrder: 1500,
            condition: ({ row }) => row.id !== 1,
        });
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([
            row(1, 'Emma', { actions: [] }),
            row(3, 'Mia', { actions: [] }),
        ])));
        wrapper = mountTable();
        await flushPromises();

        expect(wrapper.find('tr[data-id="1"] .data-table-col-actions').text()).toBe('');
        expect(wrapper.findAll('tr[data-id="3"] .dropdown-item').map((item) => item.text())).toEqual(['Send message']);
        globalThis.humhub.modules.vue.removeMenuEntry('users.row', 'message');
    });

    it('runs a request action after confirmation and replaces the row with the answer', async () => {
        globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({
            row: row(1, 'Emma (disabled)', { actions: [{ id: 'edit', url: '/admin/user/edit?id=1' }] }),
        }));
        wrapper = mountTable();
        await flushPromises();

        await wrapper.findAll('tr[data-id="1"] .dropdown-item')[1].trigger('click');
        await flushPromises();

        expect(globalThis.humhubStubs.modal.confirm).toHaveBeenCalledWith(expect.objectContaining({ body: 'Disable this user?', confirmText: 'Disable' }));
        expect(globalThis.humhubStubs.client.post).toHaveBeenCalledWith('/api/v2/admin/user/1/disable');
        expect(wrapper.find('tr[data-id="1"] .data-table-main-name').text()).toBe('Emma (disabled)');
        expect(wrapper.find('tr[data-id="1"]').classes()).not.toContain('is-busy');
    });

    it('does nothing when the confirmation is cancelled, and removes a row the answer removes', async () => {
        globalThis.humhubStubs.modal.confirm = vi.fn(() => Promise.resolve(false));
        wrapper = mountTable();
        await flushPromises();

        await wrapper.findAll('tr[data-id="1"] .dropdown-item')[1].trigger('click');
        await flushPromises();
        expect(globalThis.humhubStubs.client.post).not.toHaveBeenCalled();

        globalThis.humhubStubs.modal.confirm = vi.fn(() => Promise.resolve(true));
        globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({ removed: true }));
        await wrapper.findAll('tr[data-id="1"] .dropdown-item')[1].trigger('click');
        await flushPromises();
        expect(wrapper.find('tr[data-id="1"]').exists()).toBe(false);
        expect(wrapper.find('.data-table-count').text()).toBe('1 user');
    });

    describe('a page left without rows', () => {
        // 26 users, 25 per page: page 2 holds only Mia, until she is deleted
        let total;
        const firstPage = Array.from({ length: 25 }, (unused, i) => row(i + 1, `User ${i + 1}`));
        const answer = (url) => {
            const page = Number(params(url).get('page'));
            const pages = Math.ceil(total / 25);
            const results = page === 1 ? firstPage.slice(0, total) : (total > 25 ? [row(26, 'Mia')] : []);
            return Promise.resolve(envelope(results, { total, page, pages }));
        };
        const openSecondPage = async () => {
            total = 26;
            globalThis.humhubStubs.client.get = vi.fn(answer);
            wrapper = mountTable();
            await flushPromises();
            await wrapper.findAll('.pagination button').at(-1).trigger('click');
            await flushPromises();
            expect(wrapper.find('tr[data-id="26"]').exists()).toBe(true);
            total = 25;
        };

        it('shows the page before after its last row was removed', async () => {
            await openSecondPage();
            globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({ removed: true }));
            await wrapper.findAll('tr[data-id="26"] .dropdown-item')[1].trigger('click');
            await flushPromises();

            expect(lastRequest().get('page')).toBe('1');
            expect(wrapper.findAll('tbody tr[data-id]')).toHaveLength(25);
            expect(wrapper.find('.data-table-message').exists()).toBe(false);
            expect(wrapper.find('.data-table-count').text()).toBe('25 users');
        });

        it('loads the last page when a reload finds the page empty', async () => {
            await openSecondPage();
            // E.g. after a bulk action, or the row deleted by someone else
            await wrapper.vm.fetch();
            await flushPromises();

            expect(globalThis.humhubStubs.client.get.mock.calls.map(([url]) => params(url).get('page'))).toEqual(['1', '2', '2', '1']);
            expect(wrapper.findAll('tbody tr[data-id]')).toHaveLength(25);
            expect(wrapper.find('.data-table-message').exists()).toBe(false);
        });
    });

    it('tells the page after a request action changed a row, not after a failed or cancelled one', async () => {
        const answer = { removed: true, message: 'Deleted' };
        globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve(answer));
        const listener = vi.fn();
        document.body.addEventListener('humhub:data-table:row-action', listener);
        wrapper = mountTable();
        await flushPromises();

        await wrapper.findAll('tr[data-id="1"] .dropdown-item')[1].trigger('click');
        await flushPromises();

        expect(listener).toHaveBeenCalledTimes(1);
        const event = listener.mock.calls[0][0];
        expect(event.target).toBe(wrapper.element);
        expect(event.detail).toEqual({ tableId: 'users', actionId: 'disable', rowId: 1, response: answer });

        globalThis.humhubStubs.client.post = vi.fn(() => Promise.reject({ status: 500 }));
        await wrapper.findAll('tr[data-id="2"] .dropdown-item')[1].trigger('click');
        await flushPromises();
        expect(listener).toHaveBeenCalledTimes(1);

        globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve(answer));
        globalThis.humhubStubs.modal.confirm = vi.fn(() => Promise.resolve(false));
        await wrapper.findAll('tr[data-id="2"] .dropdown-item')[1].trigger('click');
        await flushPromises();
        expect(globalThis.humhubStubs.modal.confirm).toHaveBeenCalled();
        expect(globalThis.humhubStubs.client.post).not.toHaveBeenCalled();
        expect(listener).toHaveBeenCalledTimes(1);
        document.body.removeEventListener('humhub:data-table:row-action', listener);
    });

    describe('the focus after a row action', () => {
        const removeRow = async (id) => {
            globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({ removed: true }));
            // As after the confirmation closed: the focus is back on the row's menu
            wrapper.find(`tr[data-id="${id}"] .data-table-actions-toggle`).element.focus();
            await wrapper.findAll(`tr[data-id="${id}"] .dropdown-item`)[1].trigger('click');
            await flushPromises();
        };
        const mountRows = async (rows, props = {}) => {
            globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope(rows)));
            wrapper = mountTable(props);
            await flushPromises();
        };
        const toggle = (id) => wrapper.find(`tr[data-id="${id}"] .data-table-actions-toggle`).element;
        const blur = () => document.activeElement.blur();

        afterEach(() => {
            document.querySelectorAll('.modal').forEach((dialog) => dialog.remove());
            document.body.classList.remove('modal-open');
            delete globalThis.humhub.modules.ui;
        });

        it('goes to the menu of the row that took the removed row\'s place', async () => {
            await mountRows([row(1, 'Emma'), row(2, 'Noah'), row(3, 'Mia')]);
            await removeRow(2);

            expect(wrapper.find('tr[data-id="2"]').exists()).toBe(false);
            expect(document.activeElement).toBe(toggle(3));
        });

        it('goes to the previous row after the last one, to its link when it has no menu', async () => {
            await mountRows([row(1, 'Emma'), row(2, 'Noah'), row(3, 'Mia')]);
            await removeRow(3);
            expect(document.activeElement).toBe(toggle(2));

            wrapper.unmount();
            await mountRows([row(1, 'Emma', { actions: [] }), row(2, 'Noah')]);
            await removeRow(2);
            expect(document.activeElement).toBe(wrapper.find('tr[data-id="1"] .data-table-main-name').element);
        });

        it('goes to the title after the only row, without a title to the table', async () => {
            await mountRows([row(1, 'Emma')], { title: 'Overview' });
            await removeRow(1);
            expect(wrapper.find('.data-table-message').exists()).toBe(true);
            expect(document.activeElement).toBe(wrapper.find('.card-title').element);
            expect(document.activeElement.getAttribute('tabindex')).toBe('-1');

            wrapper.unmount();
            await mountRows([row(1, 'Emma')]);
            await removeRow(1);
            expect(document.activeElement).toBe(wrapper.find('table').element);
        });

        it('takes the focus from the closing confirmation, but not from where the user went', async () => {
            await mountRows([row(1, 'Emma'), row(2, 'Noah'), row(3, 'Mia')]);
            globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({ removed: true }));
            // Bootstrap has removed `.show`: the dialog is closing, the focus still on its button
            document.body.insertAdjacentHTML('beforeend', '<div class="modal"><button type="button">Confirm</button></div>');
            document.querySelector('.modal button').focus();
            await wrapper.findAll('tr[data-id="1"] .dropdown-item')[1].trigger('click');
            await flushPromises();
            expect(document.activeElement).toBe(toggle(2));

            const search = wrapper.find('.filter-bar input').element;
            search.focus();
            await wrapper.findAll('tr[data-id="2"] .dropdown-item')[1].trigger('click');
            await flushPromises();
            expect(wrapper.find('tr[data-id="2"]').exists()).toBe(false);
            expect(document.activeElement).toBe(search);
        });

        it('follows a row that left with a reload, and finds a row that moved by its id', async () => {
            await mountRows([row(1, 'Emma'), row(2, 'Noah'), row(3, 'Mia')]);
            // An answer without `row` or `removed` reloads the page
            globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({}));
            globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([row(1, 'Emma'), row(3, 'Mia')])));
            toggle(2).focus();
            await wrapper.findAll('tr[data-id="2"] .dropdown-item')[1].trigger('click');
            await flushPromises();
            expect(document.activeElement).toBe(toggle(3));

            // The reload sorts the row elsewhere: its old place is another row's
            globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([row(3, 'Mia'), row(4, 'Liam'), row(1, 'Emma')])));
            blur();
            await wrapper.findAll('tr[data-id="1"] .dropdown-item')[1].trigger('click');
            await flushPromises();
            expect(document.activeElement).toBe(toggle(1));
        });

        it('gives the focus back to a row that stays: to its menu, to its link when the menu is gone', async () => {
            await mountRows([row(1, 'Emma'), row(2, 'Noah')]);
            // The menu closed with the focus in it
            globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({ row: row(1, 'Emma (disabled)') }));
            blur();
            await wrapper.findAll('tr[data-id="1"] .dropdown-item')[1].trigger('click');
            await flushPromises();
            expect(document.activeElement).toBe(toggle(1));

            globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({ row: row(1, 'Emma (disabled)', { actions: [] }) }));
            await wrapper.findAll('tr[data-id="1"] .dropdown-item')[1].trigger('click');
            await flushPromises();
            expect(wrapper.find('tr[data-id="1"] .data-table-actions-toggle').exists()).toBe(false);
            expect(document.activeElement).toBe(wrapper.find('tr[data-id="1"] .data-table-main-name').element);
        });

        it('focuses through ui.focus, which refuses a hidden or disabled element', async () => {
            const focus = vi.fn((element) => {
                if (element.classList.contains('data-table-actions-toggle')) {
                    return false;
                }
                element.focus();
                return true;
            });
            globalThis.humhub.modules.ui = { focus: { focus } };
            await mountRows([row(1, 'Emma'), row(2, 'Noah')]);
            await removeRow(1);
            expect(focus).toHaveBeenCalledTimes(2);
            expect(document.activeElement).toBe(wrapper.find('tr[data-id="2"] .data-table-main-name').element);
        });

        it('follows the row whose dialog reloads the table', async () => {
            const approvable = (id, name) => row(id, name, { actions: [{ id: 'approve', url: `/approve?id=${id}` }] });
            await mountRows([approvable(1, 'Emma'), approvable(2, 'Noah'), approvable(3, 'Mia')], {
                actions: [{ id: 'approve', label: 'Approve', kind: 'modal' }],
            });
            await wrapper.find('tr[data-id="2"] .dropdown-item').trigger('click');
            await flushPromises();

            // As ModalClose does once the form is saved: the dialog closes, the table loads again
            document.body.classList.add('modal-open');
            document.body.insertAdjacentHTML('beforeend', '<div class="modal"><button type="button">Save</button></div>');
            document.querySelector('.modal button').focus();
            globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([approvable(1, 'Emma'), approvable(3, 'Mia')])));
            globalThis.humhubStubs.event.trigger('humhub:data-table:refresh', { tableId: 'users' });
            await flushPromises();
            expect(document.activeElement).toBe(toggle(3));
        });

        it('leaves the focus to a dialog the table did not open while it is there', async () => {
            await mountRows([row(1, 'Emma'), row(2, 'Noah')], { title: 'Overview' });
            // E.g. a dialog of the page header, saved (ModalClose): its content is swapped, the focus
            // on <body>; closing, it gives the focus back to its own trigger
            document.body.classList.add('modal-open');
            blur();
            globalThis.humhubStubs.event.trigger('humhub:data-table:refresh', { tableId: 'users' });
            await flushPromises();
            expect(document.activeElement).toBe(document.body);

            // Without a dialog, a lost focus is handed on
            document.body.classList.remove('modal-open');
            globalThis.humhubStubs.event.trigger('humhub:data-table:refresh', { tableId: 'users' });
            await flushPromises();
            expect(document.activeElement).toBe(wrapper.find('.card-title').element);
        });

        it('forgets the row of a dialog that closed without reloading the table', async () => {
            const approvable = (id, name) => row(id, name, { actions: [{ id: 'approve', url: `/approve?id=${id}` }] });
            await mountRows([approvable(1, 'Emma'), approvable(2, 'Noah')], {
                actions: [{ id: 'approve', label: 'Approve', kind: 'modal' }],
            });
            document.body.insertAdjacentHTML('beforeend', '<div id="globalModal" class="modal"></div>');
            await wrapper.find('tr[data-id="2"] .dropdown-item').trigger('click');
            await flushPromises();
            // Cancelled
            document.getElementById('globalModal').dispatchEvent(new Event('hidden.bs.modal'));

            // Another dialog reloads the table
            document.body.classList.add('modal-open');
            blur();
            globalThis.humhubStubs.event.trigger('humhub:data-table:refresh', { tableId: 'users' });
            await flushPromises();
            expect(document.activeElement).toBe(document.body);
        });
    });

    it('submits a post action as a form with the CSRF token', async () => {
        document.head.insertAdjacentHTML('beforeend', '<meta name="csrf-param" content="_csrf"><meta name="csrf-token" content="t0k3n">');
        const submit = vi.spyOn(HTMLFormElement.prototype, 'submit').mockImplementation(() => {});
        wrapper = mountTable();
        await flushPromises();

        await wrapper.findAll('tr[data-id="1"] .dropdown-item')[2].trigger('click');
        await flushPromises();

        expect(submit).toHaveBeenCalledTimes(1);
        const form = submit.mock.contexts[0];
        expect(form.getAttribute('action')).toBe('/admin/user/impersonate?id=1');
        expect(form.method).toBe('post');
        expect(form.querySelector('input[name="_csrf"]').value).toBe('t0k3n');
        submit.mockRestore();
    });

    it('folds the columns that do not fit into the row details, the highest priority number first', async () => {
        wrapper = mountTable();
        await flushPromises();
        const wrap = wrapper.find('.data-table-wrap').element;

        // main 240 + badge 160 + 2 dates 240 + actions 48: 688 do not fit into 520.
        Object.defineProperty(wrap, 'clientWidth', { configurable: true, value: 520 });
        wrapper.vm.fold();
        await wrapper.vm.$nextTick();

        // The chevron column comes first (no checkboxes here)
        expect(wrapper.findAll('thead th').map((th) => th.text())).toEqual(['Details', 'Name', 'Last login', 'Actions']);
        expect(wrapper.find('tr[data-id="1"] > td').classes()).toContain('data-table-col-details');
        const toggle = wrapper.find('tr[data-id="1"] .data-table-details-toggle');
        expect(toggle.attributes('aria-label')).toBe('Details for Emma');
        expect(toggle.attributes('aria-expanded')).toBe('false');

        await toggle.trigger('click');
        const details = wrapper.find('.data-table-row-details');
        expect(details.findAll('dt').map((dt) => dt.text())).toEqual(['Groups', 'Registered']);
        expect(details.find('button.badge').text()).toBe('Admins');
        expect(toggle.attributes('aria-expanded')).toBe('true');

        // Back only with room to spare.
        Object.defineProperty(wrap, 'clientWidth', { configurable: true, value: 700 });
        wrapper.vm.fold();
        await wrapper.vm.$nextTick();
        expect(wrapper.findAll('thead th')).toHaveLength(4);
        Object.defineProperty(wrap, 'clientWidth', { configurable: true, value: 800 });
        wrapper.vm.fold();
        await wrapper.vm.$nextTick();
        expect(wrapper.findAll('thead th').map((th) => th.text())).toEqual(['Name', 'Groups', 'Last login', 'Registered', 'Actions']);
    });

    it('neither opens the record nor toggles the details with a click on the row\'s background', async () => {
        const assign = vi.fn();
        const location = window.location;
        delete window.location;
        window.location = { ...location, assign };
        const newTab = vi.spyOn(window, 'open').mockImplementation(() => null);
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([
            row(1, 'Emma'),
            row(2, 'Noah', { cells: { ...row(2, 'Noah').cells, name: { text: 'Noah' } } }),
        ])));
        wrapper = mountTable();
        await flushPromises();
        const first = wrapper.find('tr[data-id="1"]');

        // A row with a record: nothing, with Ctrl / Cmd neither
        await first.find('td.data-table-col-date').trigger('click');
        await first.find('td.data-table-col-date').trigger('click', { ctrlKey: true });
        await first.find('td.data-table-col-date').trigger('click', { metaKey: true });
        expect(assign).not.toHaveBeenCalled();
        expect(newTab).not.toHaveBeenCalled();
        // The record opens by its name, a real link
        expect(first.find('a.data-table-main-name').attributes('href')).toBe('/u/1');

        // With folded columns: a click on the row, with or without a record, does not expand it
        Object.defineProperty(wrapper.find('.data-table-wrap').element, 'clientWidth', { configurable: true, value: 520 });
        wrapper.vm.fold();
        await wrapper.vm.$nextTick();
        await first.find('td.data-table-col-date').trigger('click');
        await wrapper.find('tr[data-id="2"] td.data-table-col-date').trigger('click');
        expect(wrapper.find('.data-table-row-details').exists()).toBe(false);
        expect(assign).not.toHaveBeenCalled();

        // The chevron does
        await wrapper.find('tr[data-id="2"] .data-table-details-toggle').trigger('click');
        expect(wrapper.findAll('.data-table-row-details')).toHaveLength(1);

        newTab.mockRestore();
        window.location = location;
    });

    describe('the columns chooser', () => {
        const optional = [
            { key: 'name', type: 'main', label: 'Name' },
            { key: 'groups', type: 'badge', label: 'Groups', priority: 2 },
            { key: 'lastLogin', type: 'date', label: 'Last login', priority: 1 },
            { key: 'createdAt', type: 'date', label: 'Registered', priority: 3, visible: false },
            { key: 'username', type: 'text', label: 'Username', priority: 3, visible: false },
        ];
        const headers = () => wrapper.findAll('thead th').map((th) => th.text()).filter((text) => text !== 'Actions');
        const options = () => [...document.querySelectorAll('.data-table-columns-option input')];

        beforeEach(() => {
            globalThis.humhubStubs.client.ajax = vi.fn(() => Promise.resolve({}));
        });

        it('shows the default columns, or the ones the user chose', async () => {
            wrapper = mountTable({ columns: optional });
            await flushPromises();
            expect(headers()).toEqual(['Name', 'Groups', 'Last login']);

            wrapper.unmount();
            wrapper = mountTable({ columns: optional, columnChoice: ['username', 'unknown'] });
            await flushPromises();
            expect(headers()).toEqual(['Name', 'Username']);
        });

        it('chooses the columns in a dialog, within the limit, and saves the choice for the user', async () => {
            wrapper = mountTable({ columns: optional, columnsUrl: '/api/v2/account/table/users', maxColumns: 3 });
            await flushPromises();

            await wrapper.find('.data-table-columns-toggle').trigger('click');
            await flushPromises();
            expect(document.querySelector('.data-table-columns-limit').textContent).toBe('Choose up to 3 columns.');
            expect(options().map((input) => input.checked)).toEqual([true, true, false, false]);
            expect(document.querySelector('.data-table-columns-reset').disabled).toBe(true);

            options()[2].click();
            await flushPromises();
            // At the limit, the switches that are off are locked.
            expect(options().map((input) => input.disabled)).toEqual([false, false, false, true]);
            expect(document.querySelector('.data-table-columns-reset').disabled).toBe(false);

            document.querySelector('.data-table-columns-save').click();
            await flushPromises();
            expect(headers()).toEqual(['Name', 'Groups', 'Last login', 'Registered']);
            const [url, cfg] = globalThis.humhubStubs.client.ajax.mock.calls[0];
            expect(url).toBe('/api/v2/account/table/users');
            expect(cfg.method).toBe('PUT');
            expect(JSON.parse(cfg.data)).toEqual({ columns: ['groups', 'lastLogin', 'createdAt'] });
        });

        it('shows at most the limit of the columns visible by default, so a switch turned off can be turned on again', async () => {
            const visible = optional.map((column) => ({ ...column, visible: true }));
            wrapper = mountTable({ columns: visible, columnsUrl: '/api/v2/account/table/users', maxColumns: 3 });
            await flushPromises();
            expect(headers()).toEqual(['Name', 'Groups', 'Last login', 'Registered']);

            await wrapper.find('.data-table-columns-toggle').trigger('click');
            await flushPromises();
            expect(options().map((input) => input.checked)).toEqual([true, true, true, false]);
            expect(document.querySelector('.data-table-columns-reset').disabled).toBe(true);

            options()[0].click();
            await flushPromises();
            expect(options().map((input) => input.disabled)).toEqual([false, false, false, false]);
            options()[0].click();
            await flushPromises();
            expect(options().map((input) => input.checked)).toEqual([true, true, true, false]);
        });

        it('resets to the defaults and saves them as no choice', async () => {
            wrapper = mountTable({ columns: optional, columnsUrl: '/api/v2/account/table/users', columnChoice: ['username'] });
            await flushPromises();

            await wrapper.find('.data-table-columns-toggle').trigger('click');
            await flushPromises();
            document.querySelector('.data-table-columns-reset').click();
            await flushPromises();
            expect(options().map((input) => input.checked)).toEqual([true, true, false, false]);
            document.querySelector('.data-table-columns-save').click();
            await flushPromises();

            expect(headers()).toEqual(['Name', 'Groups', 'Last login']);
            expect(JSON.parse(globalThis.humhubStubs.client.ajax.mock.calls[0][1].data)).toEqual({ columns: null });
        });

        it('marks a chosen column folded away at this width', async () => {
            wrapper = mountTable({ columns: optional });
            await flushPromises();
            Object.defineProperty(wrapper.find('.data-table-wrap').element, 'clientWidth', { configurable: true, value: 470 });
            wrapper.vm.fold();
            await wrapper.vm.$nextTick();

            await wrapper.find('.data-table-columns-toggle').trigger('click');
            await flushPromises();
            const folded = [...document.querySelectorAll('.data-table-columns-option')]
                .filter((option) => option.querySelector('.data-table-columns-folded'))
                .map((option) => option.querySelector('.data-table-columns-label').firstChild.textContent.trim());
            expect(folded).toEqual(['Groups']);
        });
    });

    describe('the selection', () => {
        const bulkActions = [
            { id: 'enable', label: 'Enable', kind: 'request', bulkUrl: '/api/v2/admin/user/bulk/enable' },
            { id: 'disable', label: 'Disable', kind: 'request', bulkUrl: '/api/v2/admin/user/bulk/disable' },
            { id: 'edit', label: 'Edit', kind: 'link' },
        ];
        const offering = (id, name, ids) => row(id, name, { actions: ids.map((action) => ({ id: action, url: `/x/${id}/${action}` })) });
        const checkbox = (id) => wrapper.find(`tr[data-id="${id}"] .data-table-col-select input`);
        const bulkItems = () => wrapper.findAll('.data-table-bulk .dropdown-item').map((item) => item.text());
        // The checkbox column is chosen in the columns chooser ("Bulk select")
        const withSelect = ['groups', 'lastLogin', 'createdAt', '_select'];

        beforeEach(() => {
            globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope(
                [offering(1, 'Emma', ['disable', 'edit']), offering(2, 'Noah', ['disable']), offering(3, 'Mia', ['enable'])],
                { total: 30, pages: 2 },
            )));
            globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({ done: 2, skipped: 0, message: '2 users were changed.' }));
        });

        it('selects the row on a click beside the checkbox instead of opening it', async () => {
            const assign = vi.fn();
            const location = window.location;
            delete window.location;
            window.location = { ...location, assign };
            globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([
                row(1, 'Emma', { cells: { name: { text: 'Emma', url: '/u/emma' } } }),
            ])));
            wrapper = mountTable({ actions: bulkActions, columnChoice: withSelect });
            await flushPromises();

            await wrapper.find('tr[data-id="1"] td.data-table-col-select').trigger('click');
            await flushPromises();

            expect(checkbox(1).element.checked).toBe(true);
            expect(assign).not.toHaveBeenCalled();
            window.location = location;
        });

        it('shows the checkboxes by default where asked to', async () => {
            wrapper = mountTable({ actions: bulkActions, selectByDefault: true });
            await flushPromises();
            expect(checkbox(1).exists()).toBe(true);

            // A choice of one's own still wins
            wrapper.unmount();
            wrapper = mountTable({ actions: bulkActions, selectByDefault: true, columnChoice: ['groups'] });
            await flushPromises();
            expect(checkbox(1).exists()).toBe(false);
        });

        it('offers no checkboxes without a bulk action', async () => {
            wrapper = mountTable();
            await flushPromises();
            expect(wrapper.find('.data-table-col-select').exists()).toBe(false);
        });

        it('shows the checkboxes only while "Bulk select" is chosen', async () => {
            globalThis.humhubStubs.client.ajax = vi.fn(() => Promise.resolve({}));
            wrapper = mountTable({ actions: bulkActions, columnsUrl: '/api/v2/account/table/users' });
            await flushPromises();
            expect(wrapper.find('.data-table-col-select').exists()).toBe(false);

            await wrapper.find('.data-table-columns-toggle').trigger('click');
            await flushPromises();
            const option = [...document.querySelectorAll('.data-table-columns-option')][0];
            expect(option.textContent.trim()).toBe('Bulk select');
            option.querySelector('input').click();
            await flushPromises();
            document.querySelector('.data-table-columns-save').click();
            await flushPromises();

            expect(wrapper.find('tr[data-id="1"] .data-table-col-select input').exists()).toBe(true);
            expect(JSON.parse(globalThis.humhubStubs.client.ajax.mock.calls[0][1].data)).toEqual({ columns: ['_select', 'groups', 'lastLogin', 'createdAt'] });
        });

        it('selects rows, a range with Shift and the page, and shows the selection menu instead of the ⋮', async () => {
            wrapper = mountTable({ actions: bulkActions, columnChoice: withSelect, headerMenu: [{ id: 'export', label: 'Export', url: '/export' }] });
            await flushPromises();
            expect(wrapper.find('.card-header-actions-menu').exists()).toBe(true);

            await checkbox(1).trigger('click');
            expect(wrapper.find('tr[data-id="1"]').classes()).toContain('table-active');
            expect(wrapper.find('.data-table-bulk-toggle').text()).toBe('1');
            expect(wrapper.find('.card-header-actions-menu').exists()).toBe(false);
            expect(bulkItems()).toEqual(['Disable (1)', 'Select all 30', 'Clear selection']);
            const header = wrapper.find('thead .data-table-col-select input').element;
            expect(header.indeterminate).toBe(true);

            await checkbox(3).trigger('click', { shiftKey: true });
            expect(wrapper.find('.data-table-bulk-toggle').text()).toBe('3');
            expect(bulkItems()).toEqual(['Enable (1)', 'Disable (2)', 'Select all 30', 'Clear selection']);
            expect(header.checked).toBe(true);

            await wrapper.find('thead .data-table-col-select input').setValue(false);
            expect(wrapper.find('.data-table-bulk').exists()).toBe(false);
        });

        it('applies a bulk action to the selected rows offering it, then reloads', async () => {
            wrapper = mountTable({ actions: bulkActions, columnChoice: withSelect });
            await flushPromises();
            await wrapper.find('thead .data-table-col-select input').setValue(true);

            await wrapper.findAll('.data-table-bulk .dropdown-item').find((item) => item.text() === 'Disable (2)').trigger('click');
            await flushPromises();

            expect(globalThis.humhubStubs.modal.confirm).toHaveBeenCalledWith(expect.objectContaining({ body: 'Apply "Disable" to 2 selected entries?' }));
            expect(globalThis.humhubStubs.client.post).toHaveBeenCalledWith('/api/v2/admin/user/bulk/disable', { data: { ids: [1, 2] } });
            expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(2);
            expect(wrapper.find('.data-table-bulk').exists()).toBe(false);
        });

        it('selects every row of the filters and sends them as "all" with the filters', async () => {
            window.history.replaceState(null, '', '/admin/user/list?group=2');
            wrapper = mountTable({ actions: bulkActions, columnChoice: withSelect });
            await flushPromises();
            await checkbox(2).trigger('click');

            await wrapper.findAll('.data-table-bulk .dropdown-item').find((item) => item.text() === 'Select all 30').trigger('click');
            expect(wrapper.find('.data-table-bulk-toggle').text()).toBe('30');
            expect(bulkItems()).toEqual(['Enable', 'Disable', 'Clear selection']);

            await wrapper.findAll('.data-table-bulk .dropdown-item').find((item) => item.text() === 'Enable').trigger('click');
            await flushPromises();
            expect(globalThis.humhubStubs.modal.confirm).toHaveBeenCalledWith(expect.objectContaining({ body: 'Apply "Enable" to all 30 entries?' }));
            expect(globalThis.humhubStubs.client.post).toHaveBeenCalledWith('/api/v2/admin/user/bulk/enable?group=2', { data: { all: 1 } });
        });

        it('clears the selection with a filter or sort change, and keeps it across pages', async () => {
            wrapper = mountTable({ actions: bulkActions, columnChoice: withSelect });
            await flushPromises();
            await checkbox(1).trigger('click');

            await wrapper.findAll('.pagination button').at(-1).trigger('click');
            await flushPromises();
            expect(wrapper.find('.data-table-bulk-toggle').text()).toBe('1');

            await wrapper.find('.data-table-sort').trigger('click');
            await flushPromises();
            expect(wrapper.find('.data-table-bulk').exists()).toBe(false);
        });

        describe('the focus', () => {
            const selectPage = () => wrapper.find('thead .data-table-col-select input').element;
            const bulkItem = (label) => wrapper.findAll('.data-table-bulk .dropdown-item').find((item) => item.text() === label);
            const selectWithFocusOnMenu = async (actionsProp = bulkActions) => {
                wrapper = mountTable({ actions: actionsProp, columnChoice: withSelect });
                await flushPromises();
                await checkbox(1).trigger('click');
                await checkbox(2).trigger('click');
                wrapper.find('.data-table-bulk-toggle').element.focus();
            };

            afterEach(() => {
                document.querySelectorAll('.modal').forEach((dialog) => dialog.remove());
            });

            it('goes to the checkbox of the page after a bulk action, the selection menu kept until the reload', async () => {
                await selectWithFocusOnMenu();
                let answer;
                globalThis.humhubStubs.client.get = vi.fn(() => new Promise((resolve) => { answer = resolve; }));
                await bulkItem('Disable (2)').trigger('click');
                await flushPromises();
                expect(wrapper.find('.data-table-bulk-toggle').element).toBe(document.activeElement);

                answer(envelope([offering(3, 'Mia', ['enable'])]));
                await flushPromises();
                expect(wrapper.find('.data-table-bulk').exists()).toBe(false);
                expect(document.activeElement).toBe(selectPage());
            });

            it('goes to the table after a bulk action that left no row', async () => {
                await selectWithFocusOnMenu();
                globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([])));
                await bulkItem('Disable (2)').trigger('click');
                await flushPromises();
                expect(document.activeElement).toBe(wrapper.find('table').element);
            });

            it('goes to the checkbox of the page once a bulk dialog reloaded the table', async () => {
                globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(envelope([offering(1, 'Emma', ['message']), offering(2, 'Noah', ['message'])])));
                await selectWithFocusOnMenu([{ id: 'message', label: 'Message', kind: 'modal', bulkUrl: '/bulk/message', bulkModal: true }]);
                await bulkItem('Message (2)').trigger('click');
                await flushPromises();

                document.body.insertAdjacentHTML('beforeend', '<div class="modal"><button type="button">Send</button></div>');
                document.querySelector('.modal button').focus();
                globalThis.humhubStubs.event.trigger('humhub:data-table:refresh', { tableId: 'users' });
                await flushPromises();
                expect(wrapper.find('.data-table-bulk').exists()).toBe(false);
                expect(document.activeElement).toBe(selectPage());
            });

            it('goes to the checkbox of the page when "Clear selection" closes the selection menu', async () => {
                await selectWithFocusOnMenu();
                await bulkItem('Clear selection').trigger('click');
                await flushPromises();
                expect(wrapper.find('.data-table-bulk').exists()).toBe(false);
                expect(document.activeElement).toBe(selectPage());
            });
        });
    });

    describe('the row detail', () => {
        const detailUrl = (id) => `/shop/order/detail?id=${id}`;
        // The request of a detail: its URL with the columns the row shows, which it leaves out
        const detailRequest = (id, columns = 'name,groups,lastLogin,createdAt') => `${detailUrl(id)}&columns=${encodeURIComponent(columns)}`;
        // The rows from the table's endpoint, each detail from its own URL
        const serve = (rows, detail = (url) => Promise.resolve({ html: `<p class="order-detail">Detail of ${url}</p>` })) => {
            globalThis.humhubStubs.client.get = vi.fn((url, cfg) => (String(url).startsWith('/shop/order/detail') ? detail(url, cfg) : Promise.resolve(envelope(rows))));
        };
        const detailCalls = () => globalThis.humhubStubs.client.get.mock.calls.filter(([url]) => String(url).startsWith('/shop/order/detail'));
        const toggle = (id) => wrapper.find(`tr[data-id="${id}"] .data-table-details-toggle`);
        const deferred = () => {
            let resolve;
            let reject;
            const promise = new Promise((res, rej) => { resolve = res; reject = rej; });
            return { promise, resolve, reject };
        };

        it('has no chevron column without folded columns and without a row detail', async () => {
            wrapper = mountTable();
            await flushPromises();

            expect(wrapper.find('.data-table-col-details').exists()).toBe(false);
            expect(wrapper.find('.data-table-details-toggle').exists()).toBe(false);
        });

        it('shows the chevron at full width on the rows with a detail only', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) }), row(2, 'Noah')]);
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();

            expect(wrapper.findAll('thead th').map((th) => th.text())).toEqual(['Details', 'Name', 'Groups', 'Last login', 'Registered', 'Actions']);
            expect(toggle(1).attributes('aria-label')).toBe('Details for Emma');
            expect(toggle(1).attributes('aria-expanded')).toBe('false');
            // Noah has nothing to expand: the column's cell stays empty
            expect(wrapper.find('tr[data-id="2"] td.data-table-col-details').exists()).toBe(true);
            expect(toggle(2).exists()).toBe(false);
            // Nothing is loaded before a row is expanded
            expect(detailCalls()).toHaveLength(0);
        });

        it('keeps the chevron column on a page where no row has a detail, and on an empty one', async () => {
            serve([row(1, 'Emma'), row(2, 'Noah')]);
            wrapper = mountTable({ rowDetail: true });
            // The skeleton rows already have the column
            expect(wrapper.findAll('.data-table-skeleton')[0].find('td.data-table-col-details').exists()).toBe(true);
            await flushPromises();

            expect(wrapper.findAll('thead th').map((th) => th.text())).toEqual(['Details', 'Name', 'Groups', 'Last login', 'Registered', 'Actions']);
            expect(wrapper.find('tr[data-id="1"] td.data-table-col-details').exists()).toBe(true);
            expect(wrapper.find('.data-table-details-toggle').exists()).toBe(false);

            serve([]);
            await wrapper.vm.reload();
            await flushPromises();
            expect(wrapper.findAll('thead th').map((th) => th.text())).toContain('Details');
            expect(wrapper.find('.data-table-message td').attributes('colspan')).toBe('6');
        });

        it('shows no chevron for a detail URL in a table without row details', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })]);
            wrapper = mountTable();
            await flushPromises();

            expect(wrapper.find('.data-table-col-details').exists()).toBe(false);
        });

        it('names the detail by the row when the table has no main column', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })]);
            wrapper = mountTable({ rowDetail: true, columns: columns.filter((column) => column.type !== 'main') });
            await flushPromises();

            await toggle(1).trigger('click');
            await flushPromises();

            const group = wrapper.find('.data-table-row-detail');
            expect(group.attributes('role')).toBe('group');
            expect(group.attributes('aria-labelledby')).toBeUndefined();
            expect(group.attributes('aria-label')).toBe('Details for 1');
        });

        it('counts the chevron column when folding', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })]);
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();
            const wrap = wrapper.find('.data-table-wrap').element;

            // main 240 + badge 160 + 2 dates 240 + actions 48 = 688 fit into 700, but not with the chevron's 48
            Object.defineProperty(wrap, 'clientWidth', { configurable: true, value: 700 });
            wrapper.vm.fold();
            await wrapper.vm.$nextTick();

            expect(wrapper.findAll('thead th').map((th) => th.text())).toEqual(['Details', 'Name', 'Groups', 'Last login', 'Actions']);
        });

        it('loads the detail when the row is first expanded, busy meanwhile, and keeps it', async () => {
            const pending = deferred();
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) }), row(2, 'Noah', { detailUrl: detailUrl(2) })], () => pending.promise);
            const enhanced = [];
            globalThis.humhubStubs.additions.register('test-order-detail', '.order-detail', function ($match) {
                enhanced.push($match.text());
            });
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();

            toggle(1).element.focus();
            await toggle(1).trigger('click');
            expect(toggle(1).attributes('aria-expanded')).toBe('true');
            expect(detailCalls()).toEqual([[detailRequest(1), { dataType: 'html' }]]);

            // A group named by the row's main cell, controlled by the chevron, busy while loading
            const details = wrapper.find('.data-table-row-details');
            expect(details.attributes('id')).toBe(toggle(1).attributes('aria-controls'));
            expect(details.find('td').attributes('colspan')).toBe('6');
            // Without folded columns no empty list
            expect(details.find('dl').exists()).toBe(false);
            const region = details.find('.data-table-row-detail');
            expect(region.attributes('role')).toBe('group');
            expect(region.attributes('aria-label')).toBeUndefined();
            expect(region.attributes('aria-labelledby')).toBe(wrapper.find('tr[data-id="1"] th[scope="row"]').attributes('id'));
            expect(region.attributes('aria-busy')).toBe('true');
            expect(region.find('.visually-hidden').text()).toBe('Loading...');

            pending.resolve({ html: '<p class="order-detail">3 items, <a href="/invoice/1">invoice</a></p>' });
            await flushPromises();
            expect(region.attributes('aria-busy')).toBe('false');
            expect(region.find('.order-detail').text()).toBe('3 items, invoice');
            // HumHub's behaviours are applied to the inserted HTML, once
            expect(enhanced).toEqual(['3 items, invoice']);
            // The focus stayed on the chevron
            expect(document.activeElement).toBe(toggle(1).element);

            // Collapsed and expanded again: from the cache
            await toggle(1).trigger('click');
            expect(wrapper.find('.data-table-row-details').exists()).toBe(false);
            await toggle(1).trigger('click');
            expect(wrapper.find('.data-table-row-detail .order-detail').exists()).toBe(true);
            expect(detailCalls()).toHaveLength(1);

            // One row open at a time: expanding another row collapses the first one
            await toggle(2).trigger('click');
            expect(wrapper.findAll('.data-table-row-details')).toHaveLength(1);
            expect(toggle(1).attributes('aria-expanded')).toBe('false');
            expect(toggle(2).attributes('aria-expanded')).toBe('true');
            expect(wrapper.find('tr[data-id="1"]').classes()).not.toContain('is-expanded');
            expect(detailCalls()).toHaveLength(2);
            // Its detail stays cached
            await toggle(1).trigger('click');
            expect(toggle(2).attributes('aria-expanded')).toBe('false');
            expect(wrapper.find('.data-table-row-detail .order-detail').exists()).toBe(true);
            expect(detailCalls()).toHaveLength(2);
        });

        it('asks the detail without what the row shows, and again after another choice of columns', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })]);
            // Registered hidden by default: the table has a columns chooser
            const withHidden = columns.map((column) => (column.key === 'createdAt' ? { ...column, visible: false } : column));
            wrapper = mountTable({ rowDetail: true, columns: withHidden });
            await flushPromises();

            await toggle(1).trigger('click');
            await flushPromises();
            expect(detailCalls().map(([url]) => url)).toEqual([detailRequest(1, 'name,groups,lastLogin')]);

            // Groups goes: the open detail is asked again, without it among the row's columns
            await wrapper.find('.data-table-columns-toggle').trigger('click');
            await flushPromises();
            [...document.querySelectorAll('.data-table-columns-option')]
                .find((option) => option.textContent.trim() === 'Groups').querySelector('input').click();
            await flushPromises();
            document.querySelector('.data-table-columns-save').click();
            await flushPromises();

            expect(detailCalls().map(([url]) => url)).toEqual([detailRequest(1, 'name,groups,lastLogin'), detailRequest(1, 'name,lastLogin')]);
            expect(wrapper.find('.data-table-row-detail .order-detail').exists()).toBe(true);
        });

        it('sets the filter a badge of the detail names, showing the filter of a hidden column', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })], () => Promise.resolve({
                html: '<dl><dt>Group</dt><dd><button type="button" class="badge" data-table-filter="group" data-table-filter-value="2"'
                    + ' aria-label="Filter by Users">Users</button></dd></dl>',
            }));
            // The Groups column hidden: its filter is not in the bar
            const withHidden = columns.map((column) => (column.key === 'groups' ? { ...column, visible: false } : column));
            wrapper = mountTable({ rowDetail: true, columns: withHidden });
            await flushPromises();
            expect(wrapper.vm.shownFilters.map((filter) => filter.key)).toEqual(['q']);

            await toggle(1).trigger('click');
            await flushPromises();
            await wrapper.find('.data-table-row-detail [data-table-filter]').trigger('click');
            await flushPromises();

            // As a badge of the table: the filter set, and in the bar now, where it can be cleared
            expect(wrapper.vm.shownFilters.map((filter) => filter.key)).toEqual(['q', 'group']);
            expect(lastRequest().get('group')).toBe('2');
            // The detail is gone with the badge: the focus is on the filter's field, not lost to the page
            expect(wrapper.find('.data-table-row-detail').exists()).toBe(false);
            expect(document.activeElement.id).toBe(wrapper.vm.$refs.filterBar.inputId(filters[1]));

            // Cleared, the filter of the hidden column goes with it again
            wrapper.vm.clearFilters();
            await flushPromises();
            expect(wrapper.vm.shownFilters.map((filter) => filter.key)).toEqual(['q']);
        });

        it('leaves a link of the detail naming no filter of the table alone', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })], () => Promise.resolve({
                html: '<a href="#order" data-table-filter="unknown" data-table-filter-value="2">Order</a>',
            }));
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();
            await toggle(1).trigger('click');
            await flushPromises();
            const requests = globalThis.humhubStubs.client.get.mock.calls.length;

            const click = new MouseEvent('click', { bubbles: true, cancelable: true });
            wrapper.find('.data-table-row-detail a').element.dispatchEvent(click);
            await flushPromises();

            expect(click.defaultPrevented).toBe(false);
            expect(globalThis.humhubStubs.client.get.mock.calls).toHaveLength(requests);
        });

        it('drops the answer of a detail whose table is gone', async () => {
            const pending = deferred();
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })], () => pending.promise);
            const error = vi.spyOn(globalThis.humhub.modules.vue.log, 'error');
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();
            await toggle(1).trigger('click');

            wrapper.unmount();
            wrapper = null;
            pending.reject({ message: 'Timeout' });
            await flushPromises();

            expect(error).not.toHaveBeenCalled();
            error.mockRestore();
        });

        it('gives the focus to the filter bar\'s toggle when the filter a detail badge sets is folded away behind it', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })], () => Promise.resolve({
                html: '<button type="button" class="badge" data-table-filter="group" data-table-filter-value="2">Users</button>',
            }));
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();
            // The folded field takes no focus (no layout here: as the browser does with a field folded away)
            document.getElementById(wrapper.vm.$refs.filterBar.inputId(filters[1])).focus = () => {};

            await toggle(1).trigger('click');
            await flushPromises();
            await wrapper.find('.data-table-row-detail [data-table-filter]').trigger('click');
            await flushPromises();

            expect(lastRequest().get('group')).toBe('2');
            expect(document.activeElement).toBe(wrapper.vm.$refs.filterBar.toggleElement());
        });

        it('turns one chevron, as an accordion does', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })]);
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();

            expect(toggle(1).find('i').classes()).toEqual(['ti', 'ti-chevron-down']);
            await toggle(1).trigger('click');
            // The same icon, turned by the style of `[aria-expanded="true"]`
            expect(toggle(1).find('i').classes()).toEqual(['ti', 'ti-chevron-down']);
            expect(toggle(1).attributes('aria-expanded')).toBe('true');
        });

        describe('opening and closing', () => {
            // Vue's real <Transition> (test-utils stubs it), its classes on the details row; without
            // a stylesheet here, each step ends after Vue's two animation frames
            const mountAnimated = () => mountTable({ rowDetail: true }, { global: { stubs: { transition: false } } });
            const details = (id) => wrapper.find(`tr[data-id="${id}"] + tr.data-table-row-details`);
            const frames = () => new Promise((resolve) => { setTimeout(resolve, 100); });

            it('opens and closes the details through the transition classes the stylesheet animates', async () => {
                serve([row(1, 'Emma', { detailUrl: detailUrl(1) })]);
                wrapper = mountAnimated();
                await flushPromises();

                await toggle(1).trigger('click');
                expect(details(1).classes()).toEqual(expect.arrayContaining(['data-table-row-details-enter-from', 'data-table-row-details-enter-active']));
                await frames();
                expect(details(1).classes()).toEqual(['data-table-row-details']);

                toggle(1).element.focus();
                await toggle(1).trigger('click');
                expect(toggle(1).attributes('aria-expanded')).toBe('false');
                // Still there while it closes, then gone; the focus stays on the chevron
                expect(details(1).classes()).toEqual(expect.arrayContaining(['data-table-row-details-leave-from', 'data-table-row-details-leave-active']));
                await frames();
                expect(details(1).exists()).toBe(false);
                expect(document.activeElement).toBe(toggle(1).element);
            });

            it('closes the open row at once when another one opens, which opens as usual', async () => {
                serve([row(1, 'Emma', { detailUrl: detailUrl(1) }), row(2, 'Ana', { detailUrl: detailUrl(2) })]);
                wrapper = mountAnimated();
                await flushPromises();
                await toggle(1).trigger('click');
                await frames();

                await toggle(2).trigger('click');
                expect(details(1).exists()).toBe(false);
                expect(details(2).classes()).toContain('data-table-row-details-enter-active');
            });
        });

        it('shows the folded columns before the detail', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })]);
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();
            Object.defineProperty(wrapper.find('.data-table-wrap').element, 'clientWidth', { configurable: true, value: 520 });
            wrapper.vm.fold();
            await wrapper.vm.$nextTick();

            await toggle(1).trigger('click');
            await flushPromises();

            const cell = wrapper.find('.data-table-row-details-content');
            expect(cell.findAll('dt').map((dt) => dt.text())).toEqual(['Groups', 'Registered']);
            expect([...cell.element.children].map((child) => child.tagName)).toEqual(['DL', 'DIV']);
            expect(cell.find('.data-table-row-detail .order-detail').exists()).toBe(true);
        });

        it('shows an error with Retry when the detail fails, and loads it again', async () => {
            let fail = true;
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })], () => (fail
                ? Promise.reject({ message: 'Forbidden' })
                : Promise.resolve({ html: '<p class="order-detail">Loaded</p>' })));
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();

            await toggle(1).trigger('click');
            await flushPromises();

            const region = wrapper.find('.data-table-row-detail');
            expect(region.attributes('aria-busy')).toBe('false');
            expect(region.find('[role="alert"]').text()).toBe('The details could not be loaded.');
            const retry = region.find('.data-table-row-detail-error button');
            expect(retry.text()).toBe('Retry');

            fail = false;
            retry.element.focus();
            await retry.trigger('click');
            // "Retry" goes with the error: the focus is on the row's chevron, not lost
            expect(document.activeElement).toBe(toggle(1).element);
            await flushPromises();

            expect(region.find('[role="alert"]').exists()).toBe(false);
            expect(region.find('.order-detail').text()).toBe('Loaded');
            expect(detailCalls()).toHaveLength(2);
        });

        it('collapses the row with Escape on its chevron, and leaves the key alone on a collapsed row', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })]);
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();
            const outside = vi.fn();
            document.addEventListener('keydown', outside);

            await toggle(1).trigger('keydown', { key: 'Escape' });
            expect(outside).toHaveBeenCalledTimes(1);
            expect(wrapper.find('.data-table-row-details').exists()).toBe(false);

            await toggle(1).trigger('click');
            await flushPromises();
            await toggle(1).trigger('keydown', { key: 'Escape' });

            expect(wrapper.find('.data-table-row-details').exists()).toBe(false);
            expect(toggle(1).attributes('aria-expanded')).toBe('false');
            expect(outside).toHaveBeenCalledTimes(1);
            document.removeEventListener('keydown', outside);
        });

        it('expands the row with its chevron only, and opens the record by its name', async () => {
            const assign = vi.fn();
            const location = window.location;
            delete window.location;
            window.location = { ...location, assign };
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) }), row(2, 'Noah')]);
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();
            const first = wrapper.find('tr[data-id="1"]');
            expect(first.classes()).not.toContain('is-expanded');
            // The chevron is the keyboard control: the row is no control itself
            expect(first.attributes('tabindex')).toBeUndefined();
            expect(first.attributes('role')).toBeUndefined();

            // A click on the row's background neither expands it nor opens the record
            await first.find('td.data-table-col-date').trigger('click');
            await first.find('th.data-table-col-main').trigger('click', { ctrlKey: true });
            expect(first.classes()).not.toContain('is-expanded');
            expect(wrapper.find('.data-table-row-details').exists()).toBe(false);
            expect(assign).not.toHaveBeenCalled();

            // The chevron expands it
            await toggle(1).trigger('click');
            expect(wrapper.findAll('.data-table-row-details')).toHaveLength(1);
            expect(first.classes()).toContain('is-expanded');
            expect(toggle(1).attributes('aria-expanded')).toBe('true');
            await flushPromises();

            // The record opens by its name, a real link; the click on it does not toggle
            const name = first.find('a.data-table-main-name');
            expect(name.attributes('href')).toBe('/u/1');
            name.element.addEventListener('click', (event) => event.preventDefault());
            await name.trigger('click');
            expect(first.classes()).toContain('is-expanded');

            // Nor does a click on the row, inside the detail, on a button of the row, or in the actions cell
            await first.find('td.data-table-col-date').trigger('click');
            await wrapper.find('.data-table-row-detail .order-detail').trigger('click');
            await first.find('.data-table-actions-toggle').trigger('click');
            await first.find('td.data-table-col-actions').trigger('click');
            expect(first.classes()).toContain('is-expanded');

            // The chevron collapses it
            await toggle(1).trigger('click');
            expect(first.classes()).not.toContain('is-expanded');
            expect(wrapper.find('.data-table-row-details').exists()).toBe(false);
            expect(assign).not.toHaveBeenCalled();
            window.location = location;
        });

        it('selects the row on a click beside its checkbox instead of expanding it', async () => {
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })]);
            wrapper = mountTable({
                rowDetail: true,
                actions: [{ id: 'disable', label: 'Disable', kind: 'request', bulkUrl: '/api/v2/admin/user/bulk/disable' }],
                columnChoice: ['groups', 'lastLogin', 'createdAt', '_select'],
            });
            await flushPromises();

            // The checkbox column comes first, then the chevron column, in the columns, the head, the skeleton and the rows
            const order = ['data-table-col-select', 'data-table-col-details'];
            expect(wrapper.findAll('colgroup col').slice(0, 2).map((col) => col.classes()[0])).toEqual(order);
            expect(wrapper.findAll('thead th').slice(0, 2).map((th) => th.classes()[0])).toEqual(order);
            expect(wrapper.find('thead th.data-table-col-select input[type="checkbox"]').exists()).toBe(true);
            expect(wrapper.findAll('tr[data-id="1"] > td').slice(0, 2).map((td) => td.classes()[0])).toEqual(order);

            await wrapper.find('tr[data-id="1"] td.data-table-col-select').trigger('click');
            await flushPromises();

            expect(wrapper.find('tr[data-id="1"] .data-table-col-select input').element.checked).toBe(true);
            expect(wrapper.find('.data-table-row-details').exists()).toBe(false);
        });


        it('marks a row expanded for its folded columns too, and no longer once they are back', async () => {
            wrapper = mountTable();
            await flushPromises();
            const wrap = wrapper.find('.data-table-wrap').element;
            Object.defineProperty(wrap, 'clientWidth', { configurable: true, value: 520 });
            wrapper.vm.fold();
            await wrapper.vm.$nextTick();

            await toggle(1).trigger('click');
            expect(wrapper.find('tr[data-id="1"]').classes()).toContain('is-expanded');
            expect(wrapper.find('tr[data-id="2"]').classes()).not.toContain('is-expanded');

            Object.defineProperty(wrap, 'clientWidth', { configurable: true, value: 900 });
            wrapper.vm.fold();
            await wrapper.vm.$nextTick();
            expect(wrapper.find('.data-table-row-details').exists()).toBe(false);
            expect(wrapper.find('tr[data-id="1"]').classes()).not.toContain('is-expanded');
        });

        it('forgets the details when another list loads (a sort change), and drops a late answer', async () => {
            const pending = deferred();
            let late = true;
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })], () => (late ? pending.promise : Promise.resolve({ html: '<p class="order-detail">Fresh</p>' })));
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();
            await toggle(1).trigger('click');

            await wrapper.find('.data-table-sort').trigger('click');
            await flushPromises();
            expect(wrapper.find('.data-table-row-details').exists()).toBe(false);

            // The answer to the request of the rows before
            late = false;
            pending.resolve({ html: '<p class="order-detail">Stale</p>' });
            await flushPromises();
            await toggle(1).trigger('click');
            await flushPromises();

            expect(wrapper.find('.order-detail').text()).toBe('Fresh');
            expect(detailCalls()).toHaveLength(2);
        });

        describe('on a refresh', () => {
            const refresh = async () => {
                globalThis.humhub.modules.vue.events.trigger('humhub:data-table:refresh', { tableId: 'users' });
                await flushPromises();
            };
            let version;
            const mountExpanded = async () => {
                version = 1;
                serve(
                    [row(1, 'Emma', { detailUrl: detailUrl(1) }), row(2, 'Noah', { detailUrl: detailUrl(2) }), row(3, 'Mia', { detailUrl: detailUrl(3) })],
                    (url) => Promise.resolve({ html: `<p class="order-detail"><button type="button" class="order-edit">Edit ${url} v${version}</button></p>` }),
                );
                wrapper = mountTable({ rowDetail: true });
                await flushPromises();
                // The first row, then the second: only the second stays open
                await toggle(1).trigger('click');
                await toggle(2).trigger('click');
                await flushPromises();
                version = 2;
            };
            const detailButton = (id) => wrapper.find(`#${toggle(id).attributes('aria-controls')} .order-edit`);

            afterEach(() => {
                delete globalThis.humhub.modules.ui;
                document.body.classList.remove('modal-open');
            });

            it('keeps the expanded row open and loads its detail again', async () => {
                await mountExpanded();
                expect(detailCalls()).toHaveLength(2);

                await refresh();

                expect(toggle(1).attributes('aria-expanded')).toBe('false');
                expect(toggle(2).attributes('aria-expanded')).toBe('true');
                expect(toggle(3).attributes('aria-expanded')).toBe('false');
                expect(detailCalls().map(([url]) => url)).toEqual([detailRequest(1), detailRequest(2), detailRequest(2)]);
                expect(detailButton(2).text()).toBe(`Edit ${detailRequest(2)} v2`);
            });

            it('forgets the expanded row when it is gone', async () => {
                await mountExpanded();
                serve([row(1, 'Emma', { detailUrl: detailUrl(1) })]);

                await refresh();

                expect(wrapper.findAll('.data-table-row-details')).toHaveLength(0);
                expect(wrapper.vm.expanded).toEqual({});
            });

            it('still collapses the rows when a filter, the sort or the page changes', async () => {
                await mountExpanded();

                await wrapper.find('.data-table-sort').trigger('click');
                await flushPromises();
                expect(wrapper.find('.data-table-row-details').exists()).toBe(false);

                await toggle(1).trigger('click');
                await flushPromises();
                wrapper.vm.setFilter('group', '2');
                await flushPromises();
                expect(wrapper.find('.data-table-row-details').exists()).toBe(false);
            });

            it('moves the focus from inside a detail to its chevron, and leaves it alone elsewhere', async () => {
                await mountExpanded();
                detailButton(2).element.focus();
                expect(document.activeElement).toBe(detailButton(2).element);

                await refresh();
                expect(document.activeElement).toBe(toggle(2).element);

                // The focus on another control stays there
                const sort = wrapper.find('.data-table-sort').element;
                sort.focus();
                await refresh();
                expect(document.activeElement).toBe(sort);
            });

            it('returns a focus lost to the body to the chevron of the detail it was last in only', async () => {
                await mountExpanded();
                // Never in a detail: the table takes the lost focus, as after any reload
                document.activeElement?.blur();
                await refresh();
                expect(document.activeElement).toBe(wrapper.find('table').element);

                detailButton(2).element.focus();
                document.activeElement.blur();
                await refresh();
                expect(document.activeElement).toBe(toggle(2).element);
            });

            const openDialog = () => {
                const dialog = document.createElement('div');
                dialog.className = 'modal';
                dialog.innerHTML = '<button type="button">Save</button>';
                document.body.appendChild(dialog);
                // As Bootstrap does while a dialog is open
                document.body.classList.add('modal-open');
                dialog.querySelector('button').focus();
                return dialog;
            };

            it('lets a dialog opened from a detail give the focus back to that detail\'s chevron (ui.focus)', async () => {
                await mountExpanded();
                const handOver = vi.fn();
                globalThis.humhub.modules.ui = { focus: { handOver } };
                // Opened from the second row's detail
                detailButton(2).element.focus();
                const dialog = openDialog();
                const second = document.getElementById(toggle(2).attributes('aria-controls'));

                await refresh();

                // Only the detail the focus was last in: the dialog's trigger becomes its chevron
                expect(handOver.mock.calls).toEqual([[second, '', toggle(2).element]]);
                expect(document.activeElement).toBe(dialog.querySelector('button'));
                dialog.remove();
            });

            it('leaves a dialog alone that was not opened from a detail', async () => {
                await mountExpanded();
                const handOver = vi.fn();
                globalThis.humhub.modules.ui = { focus: { handOver } };
                // The last focus in the table was not in a detail
                wrapper.find('.data-table-sort').element.focus();
                expect(wrapper.vm.focusedDetailsId).toBe(null);
                const dialog = openDialog();

                await refresh();

                expect(handOver).not.toHaveBeenCalled();
                expect(document.activeElement).toBe(dialog.querySelector('button'));
                dialog.remove();
            });

            it('forgets the detail the focus was in once it moved on inside the table', async () => {
                await mountExpanded();
                const handOver = vi.fn();
                globalThis.humhub.modules.ui = { focus: { handOver } };
                detailButton(2).element.focus();
                document.activeElement.blur();
                wrapper.find('.data-table-sort').element.focus();
                // Then a dialog opened from the sort button's place
                const dialog = openDialog();

                await refresh();

                expect(handOver).not.toHaveBeenCalled();
                expect(document.activeElement).toBe(dialog.querySelector('button'));
                dialog.remove();
            });

            it('leaves the focus in a detail whose row an action replaced to the row\'s menu', async () => {
                await mountExpanded();
                globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({ row: row(2, 'Noah', { detailUrl: detailUrl(2) }) }));
                detailButton(2).element.focus();

                await wrapper.vm.request(wrapper.vm.rows[1], { id: 'disable', url: '/api/v2/admin/user/2/disable' });
                await flushPromises();

                expect(document.activeElement).toBe(wrapper.find('tr[data-id="2"] .data-table-actions-toggle').element);
            });

            it('keeps the rows open after reload(), a bulk action and a row action answering no row', async () => {
                await mountExpanded();

                await wrapper.vm.reload();
                await flushPromises();
                expect(toggle(2).attributes('aria-expanded')).toBe('true');

                globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({}));
                await wrapper.vm.request(wrapper.vm.rows[0], { id: 'disable', url: '/api/v2/admin/user/1/disable' });
                await flushPromises();
                expect(toggle(2).attributes('aria-expanded')).toBe('true');

                await wrapper.vm.runBulk({ id: 'disable', label: 'Disable', bulkUrl: '/api/v2/admin/user/bulk/disable' }, 1);
                await flushPromises();
                expect(globalThis.humhubStubs.client.post).toHaveBeenLastCalledWith('/api/v2/admin/user/bulk/disable', expect.anything());
                expect(toggle(2).attributes('aria-expanded')).toBe('true');
                expect(detailButton(2).exists()).toBe(true);
            });

            it('forgets the expansion of a row an action removed', async () => {
                await mountExpanded();
                globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({ removed: true }));

                await wrapper.vm.request(wrapper.vm.rows[1], { id: 'delete', url: '/api/v2/admin/user/2' });
                await flushPromises();

                expect(wrapper.vm.expanded).toEqual({});
                expect(wrapper.findAll('.data-table-row-details')).toHaveLength(0);
                expect(detailCalls()).toHaveLength(2);
            });
        });

        it('shows the answer to the latest of two overlapping loads of a row', async () => {
            const answers = [deferred(), deferred()];
            let call = 0;
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })], () => answers[call++].promise);
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();
            // As a row action does
            const replaceRow = () => {
                wrapper.vm.rows.splice(0, 1, row(1, 'Emma', { detailUrl: detailUrl(1) }));
                return wrapper.vm.$nextTick();
            };

            await toggle(1).trigger('click');
            // A row action replaced the row while its detail was loading: it loads again
            await replaceRow();
            expect(detailCalls()).toHaveLength(2);

            // The later answer first, then the outdated one
            answers[1].resolve({ html: '<p class="order-detail">Second</p>' });
            await flushPromises();
            expect(wrapper.find('.order-detail').text()).toBe('Second');
            answers[0].resolve({ html: '<p class="order-detail">First</p>' });
            await flushPromises();
            expect(wrapper.find('.order-detail').text()).toBe('Second');

            // And an outdated failure does not replace it by an error
            const failing = [deferred(), deferred()];
            call = 0;
            globalThis.humhubStubs.client.get = vi.fn(() => failing[call++].promise);
            await replaceRow();
            await replaceRow();
            failing[1].resolve({ html: '<p class="order-detail">Third</p>' });
            failing[0].reject({ message: 'Timeout' });
            await flushPromises();
            expect(wrapper.find('.data-table-row-detail [role="alert"]').exists()).toBe(false);
            expect(wrapper.find('.order-detail').text()).toBe('Third');
        });

        it('loads the detail of an expanded row again after a row action replaced the row', async () => {
            let version = 1;
            serve([row(1, 'Emma', { detailUrl: detailUrl(1) })], () => Promise.resolve({ html: `<p class="order-detail">Version ${version}</p>` }));
            globalThis.humhubStubs.client.post = vi.fn(() => Promise.resolve({ row: row(1, 'Emma', { detailUrl: detailUrl(1) }) }));
            wrapper = mountTable({ rowDetail: true });
            await flushPromises();
            await toggle(1).trigger('click');
            await flushPromises();
            expect(wrapper.find('.order-detail').text()).toBe('Version 1');

            version = 2;
            await wrapper.vm.request(wrapper.vm.rows[0], { id: 'disable', url: '/api/v2/admin/user/1/disable' });
            await flushPromises();

            expect(wrapper.find('.order-detail').text()).toBe('Version 2');
        });
    });
});
