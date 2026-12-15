import { beforeEach, describe, expect, it } from 'vitest';

// jsdom has no layout and no media queries: a strip is `stripWidth` wide (0 while hidden), its content as wide as the
// `data-w` of the shown items of its list, and the pointer is a mouse unless a test switches to touch.
let stripWidth = 500;
Object.defineProperty(HTMLElement.prototype, 'clientWidth', {
    configurable: true,
    get() {
        const strip = this.closest('[data-ui-tabs]');
        return strip && (this === strip || this.parentElement === strip) && !strip.hidden ? stripWidth : 0;
    },
});
Object.defineProperty(HTMLElement.prototype, 'scrollWidth', {
    configurable: true,
    get() {
        if (this.matches('[data-ui-tabs]') && !this.hidden) {
            return Array.from(this.querySelector('.nav').children).filter((li) => !li.hidden).reduce((sum, li) => sum + Number(li.dataset.w), 0);
        }
        return this.clientWidth;
    },
});

const mouse = { matches: true, listeners: [], addEventListener(type, fn) { this.listeners.push(fn); } };
window.matchMedia = () => mouse;
const setMouse = (matches) => {
    mouse.matches = matches;
    mouse.listeners.forEach((fn) => fn());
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

await import('../../resources/js/humhub/humhub.ui.tabs.js');
const additions = globalThis.humhubStubs.additions;

const tab = (id, w, extra = '') => `<li class="nav-item" data-w="${w}"><a id="${id}" class="${extra.includes('aria-current') ? 'active ' : ''}nav-link" href="/${id}"${extra}>${id}</a></li>`;
const strip = (tabs) => `
    <nav id="strip" class="nav-scroller" aria-label="People" data-ui-tabs>
        <ul class="nav nav-pills">
            ${tabs}
            <li id="more" class="nav-item nav-pills-more dropdown" data-w="40" hidden>
                <button id="toggle" type="button" class="nav-link" aria-label="More tabs" data-bs-toggle="dropdown"></button>
                <ul id="menu" class="dropdown-menu dropdown-menu-end"></ul>
            </li>
        </ul>
    </nav>`;
const PEOPLE = tab('users', 100, ' aria-current="page"') +
    tab('invitations', 100) +
    tab('approvals', 100) +
    tab('groups', 100) +
    tab('profiles', 100);

const load = (markup) => {
    document.body.innerHTML = markup;
    additions.applyTo(window.jQuery(document.body));
    report();
};
const ids = (selector) => Array.from(document.querySelectorAll(selector)).map((el) => el.id);
const inStrip = () => ids('#strip > .nav > .nav-item > a');
const inMenu = () => ids('#menu > li > a');
const more = () => document.getElementById('more');

describe('ui.tabs', () => {
    beforeEach(() => {
        stripWidth = 500;
        mouse.matches = true;
        observed.clear();
        document.body.innerHTML = '';
    });

    it('keeps the menu hidden while the tabs fit', () => {
        load(strip(PEOPLE));

        expect(inStrip()).toEqual(['users', 'invitations', 'approvals', 'groups', 'profiles']);
        expect(more().hidden).toBe(true);
    });

    it('moves the last tabs that do not fit into the menu, in their order, as menu items', () => {
        stripWidth = 300;
        load(strip(tab('users', 100, ' aria-current="page"') +
            tab('invitations', 100, ' data-pjax-prevent') +
            tab('approvals', 100, ' data-sort-order="30"') +
            tab('groups', 100) +
            tab('profiles', 100)));

        expect(more().hidden).toBe(false);
        expect(inStrip()).toEqual(['users', 'invitations']);
        expect(inMenu()).toEqual(['approvals', 'groups', 'profiles']);
        const approvals = document.getElementById('approvals');
        expect(approvals.className).toBe('dropdown-item');
        expect(approvals.parentElement.className).toBe('');
        expect(approvals.getAttribute('data-sort-order')).toBe('30');
    });

    it('keeps the active tab in the strip and moves the others', () => {
        stripWidth = 350;
        load(strip(tab('users', 100) + tab('invitations', 100) + tab('approvals', 100) +
            tab('groups', 100, ' aria-current="page"')));

        expect(inStrip()).toEqual(['users', 'invitations', 'groups']);
        expect(inMenu()).toEqual(['approvals']);
        expect(document.getElementById('groups').getAttribute('aria-current')).toBe('page');
    });

    it('lays the strip out again when its width changes', () => {
        stripWidth = 300;
        load(strip(PEOPLE));
        expect(inMenu()).toEqual(['approvals', 'groups', 'profiles']);

        stripWidth = 450;
        report();
        expect(inStrip()).toEqual(['users', 'invitations', 'approvals', 'groups']);
        expect(inMenu()).toEqual(['profiles']);

        stripWidth = 600;
        report();
        expect(inStrip()).toEqual(['users', 'invitations', 'approvals', 'groups', 'profiles']);
        expect(document.getElementById('profiles').className).toBe('nav-link');
        expect(document.getElementById('profiles').parentElement.className).toBe('nav-item');
        expect(more().hidden).toBe(true);
    });

    it('lets a touch screen scroll the strip instead', () => {
        stripWidth = 300;
        load(strip(PEOPLE));
        expect(inMenu()).toHaveLength(3);

        setMouse(false);
        expect(inStrip()).toEqual(['users', 'invitations', 'approvals', 'groups', 'profiles']);
        expect(more().hidden).toBe(true);

        setMouse(true);
        expect(inMenu()).toHaveLength(3);
    });

    it('fades a strip that scrolls on a touch screen at each edge with tabs behind it, on scroll', () => {
        stripWidth = 300;
        mouse.matches = false;
        document.body.innerHTML = strip(PEOPLE);
        const el = document.getElementById('strip');
        let scrollLeft = 0;
        Object.defineProperty(el, 'scrollLeft', { get: () => scrollLeft, set: (v) => { scrollLeft = v; } });
        additions.applyTo(window.jQuery(document.body));
        report();
        const fades = () => ['has-start-fade', 'has-end-fade'].filter((c) => el.classList.contains(c));
        expect(fades()).toEqual(['has-end-fade']);

        for (const [at, expected] of [[100, ['has-start-fade', 'has-end-fade']], [200, ['has-start-fade']], [0, ['has-end-fade']]]) {
            scrollLeft = at;
            el.dispatchEvent(new Event('scroll'));
            expect(fades()).toEqual(expected);
        }
    });

    it('fades no strip that fits, nor one with a mouse', () => {
        mouse.matches = false;
        load(strip(PEOPLE));
        expect(document.getElementById('strip').className).not.toMatch(/fade/);

        stripWidth = 300;
        setMouse(true);
        expect(inMenu()).toHaveLength(3);
        expect(document.getElementById('strip').className).not.toMatch(/fade/);
    });

    it('leaves entries that are not a single link in the strip', () => {
        stripWidth = 300;
        load(strip(PEOPLE.replace(tab('groups', 100),
            '<li class="nav-item" data-w="100"><div id="widget" class="dropdown"><button type="button">Groups</button></div></li>')));

        expect(document.getElementById('widget').closest('#strip > .nav > li')).not.toBeNull();
        expect(inMenu()).toEqual(['invitations', 'approvals', 'profiles']);
    });

    it('waits until a hidden strip is shown', () => {
        document.body.innerHTML = strip(PEOPLE);
        document.getElementById('strip').hidden = true;
        stripWidth = 300;
        additions.applyTo(window.jQuery(document.body));
        report();
        expect(inMenu()).toEqual([]);

        document.getElementById('strip').hidden = false;
        report();
        expect(inMenu()).toEqual(['approvals', 'groups', 'profiles']);
    });

    it('hands the focus of a tab moved into the menu to the toggle', () => {
        load(strip(PEOPLE));
        document.getElementById('profiles').focus();

        stripWidth = 300;
        report();
        expect(document.activeElement.id).toBe('toggle');
    });

    it('lets go of strips that left the document', () => {
        load(strip(PEOPLE));
        const old = document.getElementById('strip');
        load(strip(PEOPLE));

        expect(observed.has(old)).toBe(false);
        expect(observed.has(document.getElementById('strip'))).toBe(true);
    });
});
