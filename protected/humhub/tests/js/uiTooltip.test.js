import { beforeEach, describe, expect, it } from 'vitest';

// Stands in for bootstrap.Tooltip: records instances, their config and whether they are shown.
class TooltipStub {
    constructor(el, config) {
        this.el = el;
        this.config = config || {};
        // Where Bootstrap keeps the config, with the trigger of the data attributes
        this._config = this.config;
        this.shown = false;
        this.constructor.instances.set(el, this);
    }

    _isShown() {
        return this.shown;
    }

    // As Bootstrap: a cancelable show event on the trigger first, then a new tooltip element whose id
    // replaces the trigger's aria-describedby
    show() {
        const event = new Event(`show.bs.${this.constructor.NAME}`, { bubbles: true, cancelable: true });
        this.el.dispatchEvent(event);
        if (!event.defaultPrevented) {
            this.shown = true;
            this.tipId = `${this.constructor.NAME}${++TooltipStub.uid}`;
            this.el.setAttribute('aria-describedby', this.tipId);
        }
    }

    // As Bootstrap: a cancelable hide event on the trigger first; once hidden, aria-describedby goes
    hide() {
        const event = new Event(`hide.bs.${this.constructor.NAME}`, { bubbles: true, cancelable: true });
        this.el.dispatchEvent(event);
        if (!event.defaultPrevented) {
            const wasShown = this.shown;
            this.shown = false;
            if (wasShown) {
                this.el.removeAttribute('aria-describedby');
                this.el.dispatchEvent(new Event(`hidden.bs.${this.constructor.NAME}`, { bubbles: true }));
            }
        }
    }

    static getInstance(el) {
        return this.instances.get(el) || null;
    }

    static getOrCreateInstance(el, config) {
        return this.getInstance(el) || new this(el, config);
    }
}
TooltipStub.NAME = 'tooltip';
TooltipStub.instances = new Map();
TooltipStub.uid = 0;

// Stands in for bootstrap.Popover, which extends the tooltip with events of its own name
class PopoverStub extends TooltipStub {}
PopoverStub.NAME = 'popover';
PopoverStub.instances = new Map();

globalThis.bootstrap = { Tooltip: TooltipStub, Popover: PopoverStub };

// Stands in for ResizeObserver, which jsdom lacks: records what is observed; `resize()` calls back as a browser does
// after a layout
class ResizeObserverStub {
    constructor(callback) {
        this.callback = callback;
        this.targets = new Set();
        ResizeObserverStub.instance = this;
    }

    observe(el) {
        this.targets.add(el);
    }

    unobserve(el) {
        this.targets.delete(el);
    }

    resize(...elements) {
        this.callback(elements.map((target) => ({ target })), this);
    }
}
globalThis.ResizeObserver = ResizeObserverStub;

await import('../../resources/js/humhub/humhub.ui.appearance.js');
await import('../../resources/js/humhub/humhub.ui.tooltip.js');

const root = document.documentElement;
const html = (markup) => {
    document.body.innerHTML = markup;
};
const byId = (id) => document.getElementById(id);
const fire = (el, type) => el.dispatchEvent(new Event(type, { bubbles: true }));
const pressTab = () => document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', bubbles: true }));
const pointerDown = () => document.dispatchEvent(new Event('pointerdown', { bubbles: true }));

describe('ui.tooltip', () => {
    beforeEach(() => {
        TooltipStub.instances.clear();
        PopoverStub.instances.clear();
        root.removeAttribute('data-hh-input-modality');
        html('<button id="b" class="tt" title="Name">x</button><span id="plain">y</span>');
    });

    it('creates and shows the tooltip on hover, with the hover trigger only', () => {
        fire(byId('b'), 'mouseover');
        const tooltip = TooltipStub.getInstance(byId('b'));
        expect(tooltip.shown).toBe(true);
        expect(tooltip.config.trigger).toBe('hover');
        // Time to move the pointer onto the tooltip
        expect(tooltip.config.delay).toEqual({ show: 0, hide: 150 });
    });

    it('ignores elements without a tooltip', () => {
        fire(byId('plain'), 'mouseover');
        fire(byId('plain'), 'focusin');
        expect(TooltipStub.instances.size).toBe(0);
    });

    it('reads data-bs-title on every opening, so a text changed later (a count) is the current one', () => {
        html('<span id="count" data-bs-toggle="tooltip" data-bs-title="12 Followers">12</span>');
        const el = byId('count');
        fire(el, 'mouseover');
        const title = TooltipStub.getInstance(el).config.title;
        expect(title.call(el)).toBe('12 Followers');

        el.setAttribute('data-bs-title', '13 Followers');
        expect(title.call(el)).toBe('13 Followers');
    });

    it('leaves a trigger with title only to Bootstrap, which reads its title', () => {
        fire(byId('b'), 'mouseover');
        const el = byId('b');
        expect(TooltipStub.getInstance(el).config.title.call(el)).toBe('');
    });

    it('shows the tooltip on focus when the focus moves by keyboard', () => {
        pressTab();
        fire(byId('b'), 'focusin');
        expect(TooltipStub.getInstance(byId('b')).shown).toBe(true);
    });

    it('does not show the tooltip on focus after a click', () => {
        pointerDown();
        fire(byId('b'), 'focusin');
        expect(TooltipStub.getInstance(byId('b'))).toBeNull();
    });

    it('hides the tooltip when the focus leaves', () => {
        pressTab();
        fire(byId('b'), 'focusin');
        fire(byId('b'), 'focusout');
        expect(TooltipStub.getInstance(byId('b')).shown).toBe(false);
    });

    it('hides every shown tooltip on Escape and keeps the key from closing more', () => {
        fire(byId('b'), 'mouseover');
        let reachedBody = false;
        document.body.addEventListener('keydown', () => { reachedBody = true; }, { once: true });
        byId('b').dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }));
        expect(TooltipStub.getInstance(byId('b')).shown).toBe(false);
        expect(reachedBody).toBe(false);
    });

    it('hides the tooltip on a click whose propagation is stopped (the remove button of a chip)', () => {
        html('<span class="chip"><button id="remove" data-bs-toggle="tooltip" data-bs-title="Remove Marketing">x</button></span>');
        const remove = byId('remove');
        remove.addEventListener('click', (e) => {
            e.stopPropagation();
            remove.closest('.chip').remove();
        });
        fire(remove, 'mouseover');
        expect(TooltipStub.getInstance(remove).shown).toBe(true);

        remove.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        expect(TooltipStub.getInstance(remove).shown).toBe(false);
    });

    it('removes orphaned tooltip elements on a click and keeps referenced ones', () => {
        document.body.insertAdjacentHTML('beforeend', '<div class="tooltip show" id="tooltip-orphan">o</div>'
            + '<div class="tooltip show" id="tooltip-live">l</div><button id="ref" aria-describedby="tooltip-live">r</button>');
        document.body.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        expect(byId('tooltip-orphan')).toBeNull();
        expect(byId('tooltip-live')).not.toBeNull();
    });

    it('lets Escape through when no tooltip is shown', () => {
        let reachedBody = false;
        document.body.addEventListener('keydown', () => { reachedBody = true; }, { once: true });
        byId('b').dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        expect(reachedBody).toBe(true);
    });

    it('hides the tooltip on a click, so Escape passes through afterwards', () => {
        fire(byId('b'), 'mouseover');
        byId('b').dispatchEvent(new MouseEvent('click', { bubbles: true }));
        expect(TooltipStub.getInstance(byId('b')).shown).toBe(false);
        let reachedBody = false;
        document.body.addEventListener('keydown', () => { reachedBody = true; }, { once: true });
        byId('b').dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        expect(reachedBody).toBe(true);
    });

    describe('hoverable (WCAG 1.4.13)', () => {
        // jsdom keeps the hover state of the last mouseover, as a browser does of the pointer
        const showWithTip = () => {
            fire(byId('b'), 'mouseover');
            const tooltip = TooltipStub.getInstance(byId('b'));
            tooltip.tip = document.createElement('div');
            document.body.appendChild(tooltip.tip);
            return tooltip;
        };

        it('keeps the tooltip while the pointer is on it, and hides it when the pointer leaves it', () => {
            const tooltip = showWithTip();

            // Bootstrap hides it when the pointer left the trigger for the tooltip
            fire(tooltip.tip, 'mouseover');
            tooltip.hide();
            expect(tooltip.shown).toBe(true);

            fire(byId('plain'), 'mouseover');
            tooltip.tip.dispatchEvent(new Event('mouseleave'));
            expect(tooltip.shown).toBe(false);
        });

        it('keeps it when the pointer goes back from the tooltip to the trigger', () => {
            const tooltip = showWithTip();
            fire(tooltip.tip, 'mouseover');
            tooltip.hide();

            fire(byId('b'), 'mouseover');
            tooltip.tip.dispatchEvent(new Event('mouseleave'));
            expect(tooltip.shown).toBe(true);
        });

        it('hides the tooltip when the pointer is elsewhere', () => {
            const tooltip = showWithTip();
            fire(byId('plain'), 'mouseover');

            tooltip.hide();
            expect(tooltip.shown).toBe(false);
        });

        it('still hides it on Escape while the pointer is on it', () => {
            const tooltip = showWithTip();
            fire(tooltip.tip, 'mouseover');

            byId('b').dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }));
            expect(tooltip.shown).toBe(false);
        });
    });

    // The image preview of a file row (`FileRow.vue`) is extra content on hover as a tooltip is
    describe('a popover shown on hover (WCAG 1.4.13)', () => {
        const showPopover = (trigger) => {
            html('<span id="p" class="po">photo.png</span><span id="plain">y</span>');
            const popover = new PopoverStub(byId('p'), { trigger });
            fire(byId('p'), 'mouseover');
            popover.show();
            popover.tip = document.createElement('div');
            document.body.appendChild(popover.tip);
            return popover;
        };

        it('keeps the popover while the pointer is on it, and hides it when the pointer leaves it', () => {
            const popover = showPopover('hover');

            fire(popover.tip, 'mouseover');
            popover.hide();
            expect(popover.shown).toBe(true);

            fire(byId('plain'), 'mouseover');
            popover.tip.dispatchEvent(new Event('mouseleave'));
            expect(popover.shown).toBe(false);
        });

        it('hides the popover on Escape and keeps the key from closing more', () => {
            const popover = showPopover('hover');
            fire(popover.tip, 'mouseover');
            let reachedBody = false;
            document.body.addEventListener('keydown', () => { reachedBody = true; }, { once: true });

            byId('p').dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }));

            expect(popover.shown).toBe(false);
            expect(reachedBody).toBe(false);
        });

        it('leaves a popover opened by a click to its own handling', () => {
            const popover = showPopover('click');

            byId('p').dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }));

            expect(popover.shown).toBe(true);
        });
    });

    describe('a trigger inside a link or button', () => {
        beforeEach(() => {
            html('<a id="link" href="/perma"><time id="time" class="tt" title="Created at: 21 Nov">21 Nov</time></a>'
                + '<a id="two" href="/x"><span class="tt" title="A">a</span><span class="tt" title="B">b</span></a>');
        });

        it('shows its tooltip when the link gets the keyboard focus, and hides it when the focus leaves', () => {
            pressTab();
            fire(byId('link'), 'focusin');
            expect(TooltipStub.getInstance(byId('time')).shown).toBe(true);

            fire(byId('link'), 'focusout');
            expect(TooltipStub.getInstance(byId('time')).shown).toBe(false);
        });

        it('shows none for a link with several', () => {
            pressTab();
            fire(byId('two'), 'focusin');
            expect(TooltipStub.instances.size).toBe(0);
        });
    });

    describe('a text cut off (data-tooltip="overflow", WCAG 1.4.12)', () => {
        // jsdom lays nothing out: the sizes say whether the text is cut off
        const size = (el, scrollWidth, clientWidth) => {
            Object.defineProperty(el, 'scrollWidth', { value: scrollWidth, configurable: true });
            Object.defineProperty(el, 'clientWidth', { value: clientWidth, configurable: true });
        };

        beforeEach(() => {
            html('<a id="toggle" href="#"><div id="name" data-tooltip="overflow"><strong>Maximiliane Wolkenstein</strong><br>'
                + '<span>System Administration</span></div><span id="dot" class="tt" title="Online"></span></a>');
        });

        it('shows its full text as tooltip while it is cut off', () => {
            size(byId('name'), 274, 200);
            fire(byId('name'), 'mouseover');

            const tooltip = TooltipStub.getInstance(byId('name'));
            expect(tooltip.shown).toBe(true);
            // The text itself; a browser's innerText also turns the line break into a space, jsdom has none
            expect(tooltip.config.title.call(byId('name'))).toBe('Maximiliane WolkensteinSystem Administration');
        });

        it('shows none when the text fits', () => {
            size(byId('name'), 150, 200);
            fire(byId('name'), 'mouseover');

            expect(TooltipStub.getInstance(byId('name')).shown).toBe(false);
        });

        it('wins over the other triggers of a focused link while it is cut off', () => {
            size(byId('name'), 274, 200);
            pressTab();
            fire(byId('toggle'), 'focusin');

            expect(TooltipStub.getInstance(byId('name')).shown).toBe(true);
            expect(TooltipStub.getInstance(byId('dot'))).toBeNull();
        });

        it('leaves a focused link without tooltip when the text fits and it has other triggers', () => {
            size(byId('name'), 150, 200);
            pressTab();
            fire(byId('toggle'), 'focusin');

            expect(TooltipStub.instances.size).toBe(0);
        });

        it('leaves the other tooltips when the text fits and shows none', () => {
            fire(byId('dot'), 'mouseover');
            size(byId('name'), 150, 200);
            fire(byId('name'), 'mouseover');

            expect(TooltipStub.getInstance(byId('dot')).shown).toBe(true);
        });
    });

    describe('a text cut off that the keyboard cannot reach otherwise (WCAG 2.1.1)', () => {
        const size = (el, scrollWidth, clientWidth) => {
            Object.defineProperty(el, 'scrollWidth', { value: scrollWidth, configurable: true });
            Object.defineProperty(el, 'clientWidth', { value: clientWidth, configurable: true });
        };
        // The observers call back after the DOM changed
        const settle = () => new Promise((resolve) => setTimeout(resolve));
        const observer = () => ResizeObserverStub.instance;

        beforeEach(async () => {
            html('<span id="value" data-tooltip="overflow">A long message</span>'
                + '<a id="link" href="#"><span id="inLink" data-tooltip="overflow">A long name</span></a>'
                + '<span id="own" data-tooltip="overflow" tabindex="-1">A long title</span>');
            await settle();
        });

        it('watches the texts cut off, those added later too, and no longer those removed', async () => {
            expect(observer().targets.has(byId('value'))).toBe(true);
            const value = byId('value');

            byId('link').insertAdjacentHTML('afterend', '<div><span id="later" data-tooltip="overflow">Later</span></div>');
            value.remove();
            await settle();

            expect(observer().targets.has(byId('later'))).toBe(true);
            expect(observer().targets.has(value)).toBe(false);
        });

        it('is a tab stop while it is cut off, and shows its tooltip on keyboard focus', () => {
            size(byId('value'), 300, 200);
            observer().resize(byId('value'));
            expect(byId('value').getAttribute('tabindex')).toBe('0');

            pressTab();
            fire(byId('value'), 'focusin');
            expect(TooltipStub.getInstance(byId('value')).shown).toBe(true);

            size(byId('value'), 150, 200);
            observer().resize(byId('value'));
            expect(byId('value').hasAttribute('tabindex')).toBe(false);
        });

        it('leaves a text in a link, and a tabindex of its own, alone', () => {
            byId('link').insertAdjacentHTML('afterend', '<span id="ownStop" data-tooltip="overflow" tabindex="0">A long title</span>');
            const own = ['inLink', 'own', 'ownStop'].map(byId);
            own.forEach((el) => size(el, 300, 200));
            observer().resize(...own);

            expect(byId('inLink').hasAttribute('tabindex')).toBe(false);
            expect(byId('own').getAttribute('tabindex')).toBe('-1');

            own.forEach((el) => size(el, 150, 200));
            observer().resize(...own);
            expect(byId('own').getAttribute('tabindex')).toBe('-1');
            expect(byId('ownStop').getAttribute('tabindex')).toBe('0');
        });

        it('leaves a box around a link alone: the link is the tab stop (the network name in the top bar)', async () => {
            byId('link').insertAdjacentHTML('afterend', '<div id="brand" data-tooltip="overflow"><a href="#">A long network name</a></div>'
                + '<div id="skipped" data-tooltip="overflow"><span tabindex="-1">A</span><a href="#" tabindex="-1">B</a>'
                + '<button disabled>C</button><input type="hidden" name="d"><label>E</label></div>');
            await settle();
            size(byId('brand'), 300, 200);
            size(byId('skipped'), 300, 200);
            observer().resize(byId('brand'), byId('skipped'));

            expect(byId('brand').hasAttribute('tabindex')).toBe(false);
            // Nothing inside is a tab stop: the box needs its own
            expect(byId('skipped').getAttribute('tabindex')).toBe('0');
        });

        it('gives no tab stop where the keyboard reaches the full text another way (data-tooltip-no-tab-stop), on the text or around it', async () => {
            byId('link').insertAdjacentHTML('afterend', '<span id="noStop" data-tooltip="overflow" data-tooltip-no-tab-stop>A long subject</span>'
                + '<table data-tooltip-no-tab-stop><tr><td><span id="inTable" data-tooltip="overflow">A long text</span></td></tr></table>');
            await settle();
            const elements = ['noStop', 'inTable'].map(byId);
            elements.forEach((el) => size(el, 300, 200));
            observer().resize(...elements);

            elements.forEach((el) => expect(el.hasAttribute('tabindex'), el.id).toBe(false));
            fire(byId('noStop'), 'mouseover');
            expect(TooltipStub.getInstance(byId('noStop')).shown).toBe(true);
        });

        it('leaves a text inside any other control the keyboard reaches alone, and keeps its own tab stop while cut off', async () => {
            byId('link').insertAdjacentHTML('afterend', '<details><summary><span id="inSummary" data-tooltip="overflow">A</span></summary></details>'
                + '<div role="button" tabindex="0"><span id="inRoleButton" data-tooltip="overflow">B</span></div>'
                + '<div role="tab" tabindex="-1"><span id="inTab" data-tooltip="overflow">C</span></div>'
                + '<div role="menuitem"><span id="inMenuItem" data-tooltip="overflow">D</span></div>'
                + '<div tabindex="0"><span id="inTabindex" data-tooltip="overflow">E</span></div>');
            await settle();
            const inside = ['inSummary', 'inRoleButton', 'inTab', 'inMenuItem', 'inTabindex'].map(byId);
            inside.forEach((el) => size(el, 300, 200));
            observer().resize(...inside);
            inside.forEach((el) => expect(el.hasAttribute('tabindex'), el.id).toBe(false));

            // Its own tab stop (a `tabindex` on the element itself) does not count as a control around it
            size(byId('value'), 300, 200);
            observer().resize(byId('value'));
            observer().resize(byId('value'));
            expect(byId('value').getAttribute('tabindex')).toBe('0');
        });

        it('is a tab stop inside a container focused by script (tabindex="-1": the content after pjax, a dialog)', async () => {
            byId('link').insertAdjacentHTML('afterend', '<div class="layout-content-container" tabindex="-1"><span id="inContent" data-tooltip="overflow">A</span></div>'
                + '<label><span id="inLabel" data-tooltip="overflow">B</span></label>');
            await settle();
            const elements = ['inContent', 'inLabel'].map(byId);
            elements.forEach((el) => size(el, 300, 200));
            observer().resize(...elements);

            elements.forEach((el) => expect(el.getAttribute('tabindex'), el.id).toBe('0'));
        });

        it('shows the tooltip of a text cut off inside a control the keyboard focuses (a summary, a tab)', async () => {
            byId('link').insertAdjacentHTML('afterend', '<details><summary id="summary"><span id="inSummary" data-tooltip="overflow">A</span></summary></details>'
                + '<div id="tab" role="tab" tabindex="0"><span id="inTab" data-tooltip="overflow">B</span></div>');
            await settle();
            ['inSummary', 'inTab'].forEach((id) => size(byId(id), 300, 200));

            pressTab();
            fire(byId('summary'), 'focusin');
            expect(TooltipStub.getInstance(byId('inSummary')).shown).toBe(true);
            fire(byId('tab'), 'focusin');
            expect(TooltipStub.getInstance(byId('inTab')).shown).toBe(true);
        });

        it('follows a text changed in place, and the attributes set later', async () => {
            const value = byId('value');
            size(value, 300, 200);
            value.textContent = 'A longer message';
            await settle();
            expect(value.getAttribute('tabindex')).toBe('0');

            size(value, 150, 200);
            value.firstChild.data = 'Short';
            await settle();
            expect(value.hasAttribute('tabindex')).toBe(false);

            const later = document.createElement('span');
            later.textContent = 'A long name';
            document.body.appendChild(later);
            await settle();
            size(later, 300, 200);
            later.setAttribute('data-tooltip', 'overflow');
            await settle();
            expect(later.getAttribute('tabindex')).toBe('0');
            document.body.setAttribute('data-tooltip-no-tab-stop', '');
            await settle();
            document.body.removeAttribute('data-tooltip-no-tab-stop');
            expect(later.hasAttribute('tabindex')).toBe(false);
        });

        it('hides the tooltip of a focused text that is no longer cut off', () => {
            const value = byId('value');
            size(value, 300, 200);
            observer().resize(value);
            pressTab();
            value.focus();
            fire(value, 'focusin');
            expect(TooltipStub.getInstance(value).shown).toBe(true);

            size(value, 150, 200);
            observer().resize(value);
            expect(value.hasAttribute('tabindex')).toBe(false);
            expect(TooltipStub.getInstance(value).shown).toBe(false);
        });
    });

    describe('scrolling', () => {
        beforeEach(() => {
            html('<div id="list"><button id="b" class="tt" title="Name">x</button></div>');
        });

        // Bootstrap's tooltip element, which Popper keeps next to its trigger while that scrolls
        const showWithTip = () => {
            const tooltip = TooltipStub.getInstance(byId('b'));
            tooltip.tip = document.createElement('div');
            tooltip.tip.className = 'tooltip fade show';
            document.body.appendChild(tooltip.tip);
            return tooltip;
        };
        // A scroll event does not bubble
        const scroll = (el) => el.dispatchEvent(new Event('scroll'));

        it('hides the tooltip at once when a list scrolls under it', () => {
            fire(byId('b'), 'mouseover');
            const tooltip = showWithTip();

            scroll(byId('list'));

            expect(tooltip.shown).toBe(false);
            expect(tooltip.tip.classList.contains('fade')).toBe(false);
        });

        it('hides the tooltip when the page scrolls', () => {
            fire(byId('b'), 'mouseover');
            const tooltip = showWithTip();

            scroll(document);

            expect(tooltip.shown).toBe(false);
        });

        it('keeps the tooltip of the keyboard focus, as Tab scrolls the focused control into view', () => {
            pressTab();
            byId('b').focus();
            const tooltip = showWithTip();

            scroll(byId('list'));

            expect(tooltip.shown).toBe(true);
        });

        it('hides the tooltip of a control focused by a click', () => {
            pointerDown();
            byId('b').focus();
            fire(byId('b'), 'mouseover');
            const tooltip = showWithTip();

            scroll(byId('list'));

            expect(tooltip.shown).toBe(false);
        });
    });

    describe('a description of the trigger\'s own', () => {
        const button = () => byId('b');
        const describedBy = () => button().getAttribute('aria-describedby');
        const tooltip = () => TooltipStub.getInstance(button());
        // Bootstrap sets its id after the show event; the module adds the own one after that
        const show = async () => {
            fire(button(), 'mouseover');
            await Promise.resolve();
        };

        beforeEach(() => {
            html('<p id="error">Too many files.</p><button id="b" class="tt" title="Name" aria-describedby="error">x</button>');
        });

        it('stays next to the tooltip while that shows, and is back when it hides', async () => {
            await show();
            expect(describedBy()).toBe(`error ${tooltip().tipId}`);

            tooltip().hide();
            expect(describedBy()).toBe('error');
        });

        it('stays once, also when the tooltip shows again with a new id', async () => {
            await show();
            tooltip().show();
            await Promise.resolve();

            expect(describedBy()).toBe(`error ${tooltip().tipId}`);
        });

        it('is back after hiding when it came while the tooltip showed', async () => {
            html('<p id="error">Too many files.</p><button id="b" class="tt" title="Name">x</button>');
            await show();
            // As Vue renders a message
            button().setAttribute('aria-describedby', 'error');

            tooltip().hide();
            expect(describedBy()).toBe('error');
        });

        it('stays gone after hiding when it went while the tooltip showed', async () => {
            await show();
            button().removeAttribute('aria-describedby');

            tooltip().hide();
            expect(describedBy()).toBeNull();
        });

        it('leaves a trigger without one to Bootstrap', async () => {
            html('<button id="b" class="tt" title="Name">x</button>');
            await show();
            expect(describedBy()).toBe(tooltip().tipId);

            tooltip().hide();
            expect(describedBy()).toBeNull();
        });
    });

    describe('one at a time', () => {
        beforeEach(() => {
            html('<button id="b" class="tt" title="Name">x</button><button id="c" class="tt" title="Other">y</button>');
        });

        it('closes the others at once, without fading out, when a tooltip shows', () => {
            fire(byId('b'), 'mouseover');
            const first = TooltipStub.getInstance(byId('b'));
            first.tip = document.createElement('div');
            first.tip.className = 'tooltip fade show';

            // Before its hide delay is over
            fire(byId('c'), 'mouseover');

            expect(first.shown).toBe(false);
            expect(first.tip.classList.contains('fade')).toBe(false);
            expect(TooltipStub.getInstance(byId('c')).shown).toBe(true);
        });

        it('closes the tooltip of the pointer when one shows on keyboard focus', () => {
            fire(byId('b'), 'mouseover');
            pressTab();
            fire(byId('c'), 'focusin');

            expect(TooltipStub.getInstance(byId('b')).shown).toBe(false);
            expect(TooltipStub.getInstance(byId('c')).shown).toBe(true);
        });
    });
});
