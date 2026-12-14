import { beforeEach, describe, expect, it } from 'vitest';

// jsdom has no layout and no media queries: a list and its box are `boxWidth` wide (0 while hidden), the list's content
// as wide as the `data-w` of its shown items, and the pointer is a mouse unless a test switches to touch.
let boxWidth = 500;
const isHidden = (el) => Boolean(el.closest('[hidden]'));
Object.defineProperty(HTMLElement.prototype, 'clientWidth', {
    configurable: true,
    get() {
        const list = this.matches('.nav-overflow') ? this : this.querySelector(':scope > .nav-overflow');
        return list && !isHidden(this) ? boxWidth : 0;
    },
});
Object.defineProperty(HTMLElement.prototype, 'scrollWidth', {
    configurable: true,
    get() {
        if (this.matches('.nav-overflow') && !isHidden(this)) {
            return Array.from(this.children).filter((li) => !li.hidden).reduce((sum, li) => sum + Number(li.dataset.w), 0);
        }
        return this.clientWidth;
    },
});

const touch = { matches: false, listeners: [], addEventListener(type, fn) { this.listeners.push(fn); } };
window.matchMedia = () => touch;
const setTouch = (matches) => {
    touch.matches = matches;
    touch.listeners.forEach((fn) => fn());
};

const observed = new Set();
let report = () => {};
window.ResizeObserver = class {
    constructor(callback) {
        report = () => callback(Array.from(observed).map((target) => ({ target })));
    }

    observe(el) {
        observed.add(el);
    }

    unobserve(el) {
        observed.delete(el);
    }
};

globalThis.bootstrap = { Dropdown: { getInstance: () => null } };
document.fonts = { ready: Promise.resolve() };

await import('../../resources/js/humhub/humhub.ui.navOverflow.js');
await import('../../resources/js/humhub/humhub.ui.navigation.js');
const additions = globalThis.humhubStubs.additions;
const navigation = globalThis.humhub.modules['ui.navigation'];

const entry = (id, w, extra = '') => `<li class="nav-item" data-w="${w}"><a id="${id}" class="${extra.includes('aria-current') ? 'active ' : ''}nav-link" href="/${id}"${extra}>${id}</a></li>`;
const nav = (entries, listClass = '', listId = 'list') => `
    <nav id="box" aria-label="People">
        <ul id="${listId}" class="nav nav-pills nav-overflow ${listClass}">
            ${entries}
            <li id="more" class="nav-item nav-overflow-more dropdown" data-w="40" hidden>
                <button id="toggle" type="button" class="nav-link" aria-label="More" data-bs-toggle="dropdown"></button>
                <ul id="menu" class="dropdown-menu dropdown-menu-end"></ul>
            </li>
        </ul>
    </nav>`;
const PEOPLE = entry('users', 100, ' aria-current="page"') +
    entry('invitations', 100) +
    entry('approvals', 100) +
    entry('groups', 100) +
    entry('profiles', 100);

const load = (markup) => {
    document.body.innerHTML = markup;
    additions.applyTo(window.jQuery(document.body));
    report();
};
const ids = (selector) => Array.from(document.querySelectorAll(selector)).map((el) => el.id);
const inList = () => ids('.nav-overflow > .nav-item > a');
const inMenu = () => ids('#menu > li > a');
const more = () => document.getElementById('more');

describe('ui.navOverflow', () => {
    beforeEach(() => {
        boxWidth = 500;
        touch.matches = false;
        observed.clear();
        document.body.innerHTML = '';
    });

    it('keeps the menu hidden while the entries fit', () => {
        load(nav(PEOPLE));

        expect(inList()).toEqual(['users', 'invitations', 'approvals', 'groups', 'profiles']);
        expect(more().hidden).toBe(true);
    });

    it('moves the last entries that do not fit into the menu, in their order, as menu items', () => {
        boxWidth = 300;
        load(nav(entry('users', 100, ' aria-current="page"') +
            entry('invitations', 100, ' data-pjax-prevent') +
            entry('approvals', 100, ' data-sort-order="30"') +
            entry('groups', 100) +
            entry('profiles', 100)));

        expect(more().hidden).toBe(false);
        expect(inList()).toEqual(['users', 'invitations']);
        expect(inMenu()).toEqual(['approvals', 'groups', 'profiles']);
        const approvals = document.getElementById('approvals');
        expect(approvals.className).toBe('dropdown-item');
        expect(approvals.parentElement.className).toBe('');
        expect(approvals.getAttribute('data-sort-order')).toBe('30');
    });

    it('keeps the active entry in the list and moves the others', () => {
        boxWidth = 350;
        load(nav(entry('users', 100) + entry('invitations', 100) + entry('approvals', 100) +
            entry('groups', 100, ' aria-current="page"')));

        expect(inList()).toEqual(['users', 'invitations', 'groups']);
        expect(inMenu()).toEqual(['approvals']);
        expect(document.getElementById('groups').getAttribute('aria-current')).toBe('page');
    });

    it('lays the list out again when its box changes, and gives all entries back once they fit (a column)', () => {
        boxWidth = 300;
        load(nav(PEOPLE));
        expect(inMenu()).toEqual(['approvals', 'groups', 'profiles']);

        boxWidth = 450;
        report();
        expect(inList()).toEqual(['users', 'invitations', 'approvals', 'groups']);
        expect(inMenu()).toEqual(['profiles']);

        boxWidth = 600;
        report();
        expect(inList()).toEqual(['users', 'invitations', 'approvals', 'groups', 'profiles']);
        expect(document.getElementById('profiles').className).toBe('nav-link');
        expect(document.getElementById('profiles').parentElement.className).toBe('nav-item');
        expect(more().hidden).toBe(true);
    });

    it('keeps all entries in a column, even when a label is wider than the column', () => {
        boxWidth = 300;
        load(nav(PEOPLE));
        expect(inMenu()).toHaveLength(3);

        document.getElementById('list').style.flexDirection = 'column';
        report();
        expect(inList()).toEqual(['users', 'invitations', 'approvals', 'groups', 'profiles']);
        expect(more().hidden).toBe(true);
    });

    it('lets the list scroll on a touch screen instead, and uses the menu again with a mouse', () => {
        boxWidth = 300;
        load(nav(PEOPLE));
        expect(inMenu()).toHaveLength(3);

        setTouch(true);
        expect(inList()).toEqual(['users', 'invitations', 'approvals', 'groups', 'profiles']);
        expect(more().hidden).toBe(true);

        setTouch(false);
        expect(inMenu()).toHaveLength(3);
    });

    it('keeps the menu on a touch screen with nav-overflow-no-scroll', () => {
        boxWidth = 300;
        touch.matches = true;
        load(nav(PEOPLE, 'nav-overflow-no-scroll'));

        expect(inMenu()).toEqual(['approvals', 'groups', 'profiles']);
    });

    it('scrolls the active entry into view on a touch screen', () => {
        boxWidth = 300;
        touch.matches = true;
        document.body.innerHTML = nav(entry('users', 100) + entry('invitations', 100) + entry('approvals', 100) +
            entry('groups', 100, ' aria-current="page"'));
        const list = document.getElementById('list');
        let scrollLeft = 0;
        Object.defineProperty(list, 'scrollLeft', { get: () => scrollLeft, set: (v) => { scrollLeft = v; } });
        list.getBoundingClientRect = () => ({ left: 0, right: 300 });
        document.getElementById('groups').getBoundingClientRect = () => ({ left: 300 - scrollLeft, right: 400 - scrollLeft });
        additions.applyTo(window.jQuery(document.body));
        report();

        expect(scrollLeft).toBe(100);
        report();
        expect(scrollLeft).toBe(100);
    });

    it('fades a scrolling list at each edge with entries behind it, on scroll', () => {
        boxWidth = 300;
        touch.matches = true;
        document.body.innerHTML = nav(PEOPLE);
        const list = document.getElementById('list');
        let scrollLeft = 0;
        Object.defineProperty(list, 'scrollLeft', { get: () => scrollLeft, set: (v) => { scrollLeft = v; } });
        additions.applyTo(window.jQuery(document.body));
        report();
        const fades = () => ['has-start-fade', 'has-end-fade'].filter((c) => list.classList.contains(c));
        expect(fades()).toEqual(['has-end-fade']);

        for (const [at, expected] of [[100, ['has-start-fade', 'has-end-fade']], [200, ['has-start-fade']], [0, ['has-end-fade']]]) {
            scrollLeft = at;
            list.dispatchEvent(new Event('scroll'));
            expect(fades()).toEqual(expected);
        }
    });

    it('fades no list that fits or that uses the menu (a mouse, nav-overflow-no-scroll)', () => {
        touch.matches = true;
        load(nav(PEOPLE));
        expect(document.getElementById('list').className).not.toMatch(/fade/);

        boxWidth = 300;
        load(nav(PEOPLE, 'nav-overflow-no-scroll'));
        expect(document.getElementById('list').className).not.toMatch(/fade/);

        touch.matches = false;
        load(nav(PEOPLE));
        expect(document.getElementById('list').className).not.toMatch(/fade/);

    });

    it('leaves entries that are not a single link in the list', () => {
        boxWidth = 300;
        load(nav(PEOPLE.replace(entry('groups', 100),
            '<li class="nav-item" data-w="100"><div id="widget" class="dropdown"><button type="button">Groups</button></div></li>')));

        expect(document.getElementById('widget').closest('.nav-overflow > li')).not.toBeNull();
        expect(inMenu()).toEqual(['invitations', 'approvals', 'profiles']);
    });

    it('leaves a list without the menu alone', () => {
        boxWidth = 300;
        load(nav(PEOPLE).replace(/<li id="more"[\s\S]*?<\/ul>\s*<\/li>/, ''));

        expect(inList()).toEqual(['users', 'invitations', 'approvals', 'groups', 'profiles']);
    });

    it('waits until a hidden list is shown', () => {
        document.body.innerHTML = nav(PEOPLE);
        document.getElementById('box').hidden = true;
        boxWidth = 300;
        additions.applyTo(window.jQuery(document.body));
        report();
        expect(inMenu()).toEqual([]);

        document.getElementById('box').hidden = false;
        report();
        expect(inMenu()).toEqual(['approvals', 'groups', 'profiles']);
    });

    it('hands the focus of an entry moved into the menu to the toggle', () => {
        load(nav(PEOPLE));
        document.getElementById('profiles').focus();

        boxWidth = 300;
        report();
        expect(document.activeElement.id).toBe('toggle');
    });

    it('lets go of boxes that left the document', () => {
        load(nav(PEOPLE));
        const old = document.getElementById('box');
        load(nav(PEOPLE));

        expect(observed.has(old)).toBe(false);
        expect(observed.has(document.getElementById('box'))).toBe(true);
    });

    it('brings an entry made active in the menu back into the list (ui.navigation, after a pjax page)', () => {
        boxWidth = 300;
        load(nav(PEOPLE, '', 'top-menu-nav'));
        expect(inMenu()).toEqual(['approvals', 'groups', 'profiles']);

        navigation.setActiveItem(window.jQuery('#groups'));

        expect(inList()).toEqual(['users', 'groups']);
        expect(inMenu()).toEqual(['invitations', 'approvals', 'profiles']);
        expect([...document.getElementById('groups').classList].sort()).toEqual(['active', 'nav-link']);
        expect(document.getElementById('groups').getAttribute('aria-current')).toBe('page');
        expect(document.getElementById('users').hasAttribute('aria-current')).toBe(false);
    });
});
