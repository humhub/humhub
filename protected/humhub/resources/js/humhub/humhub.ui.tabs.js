/**
 * Pill tabs (docs/ui/tabs.md): with a mouse, the tabs of a strip (`[data-ui-tabs]`, `humhub\widgets\menu\PillTabs`)
 * that don't fit move, from the end, into its "more" menu (`.nav-pills-more`); the active tab stays. On a touch
 * screen, and without JS, the strip scrolls sideways; on a touch screen its edges with tabs behind them fade out.
 *
 * @since 1.20
 */
humhub.module('ui.tabs', function (module, require, $) {
    const STRIP = '[data-ui-tabs]';

    // A mouse sees no scrollbar on the strip and its wheel scrolls vertically; a touch screen drags the strip
    const mouse = window.matchMedia('(hover: hover) and (pointer: fine)');

    // A strip that scrolls on a touch screen fades out at each edge with tabs behind it (`scrollLeft` is negative right
    // to left)
    const setFades = function (strip) {
        const behind = strip.scrollWidth - strip.clientWidth, at = Math.abs(strip.scrollLeft);
        strip.classList.toggle('has-start-fade', !mouse.matches && at > 1);
        strip.classList.toggle('has-end-fade', !mouse.matches && at < behind - 1);
    };

    // A tab becomes a menu item (`.dropdown-item`, for Bootstrap's arrow keys) and back
    const setInMenu = (li, inMenu) => $(li).toggleClass('nav-item', !inMenu).children('a')
        .toggleClass('nav-link', !inMenu).toggleClass('dropdown-item', inMenu);

    const layout = function (strip) {
        const nav = strip.querySelector(':scope > .nav');
        const more = nav && nav.querySelector(':scope > .nav-pills-more');
        if (!more) {
            setFades(strip); // A theme's own view without the menu: the strip scrolls
            return;
        }

        const menu = more.querySelector('.dropdown-menu');
        const toggle = more.querySelector('[data-bs-toggle]');
        const focused = strip.contains(document.activeElement) ? document.activeElement : null;
        // The tabs in their original order, kept once: the active tab stays, so the menu alone doesn't give it back
        if (!$(strip).data('uiTabs')) {
            $(strip).data('uiTabs', $(nav).children().not(more).get());
        }
        const tabs = $(strip).data('uiTabs');
        // The strip too: a theme may let the list grow to its content (`min-width: min-content`)
        const overflows = () => nav.scrollWidth > nav.clientWidth || strip.scrollWidth > strip.clientWidth;

        bootstrap.Dropdown.getInstance(toggle)?.hide();

        // All back in their order (from the end: the next one is in place), without moving what already is
        for (let i = tabs.length - 1; i >= 0; i--) {
            if (tabs[i].parentNode !== nav) {
                setInMenu(tabs[i], false);
                nav.insertBefore(tabs[i], tabs[i + 1] || more);
            }
        }

        more.hidden = !(mouse.matches && overflows());
        for (let i = tabs.length - 1; i >= 0 && !more.hidden && overflows(); i--) {
            if ($(tabs[i]).children().length === 1 && $(tabs[i]).children('a:not(.active)').length) {
                setInMenu(tabs[i], true);
                menu.prepend(tabs[i]);
            }
        }
        more.hidden = !menu.children.length;
        setFades(strip);

        // A moved element loses the focus: back to it, or to the toggle of the closed menu it is in now
        if (focused && document.activeElement !== focused) {
            (menu.contains(focused) ? toggle : focused).focus();
        }
    };

    const layoutAll = () => $(STRIP).each((i, strip) => layout(strip));

    // Fires once when observing starts, then on every size change; a removed strip reports a last time
    const observer = new ResizeObserver((entries) => entries.forEach((entry) => {
        if (entry.target.isConnected) {
            layout(entry.target);
        } else {
            observer.unobserve(entry.target);
        }
    }));

    const init = function () {
        mouse.addEventListener('change', layoutAll);
        // `scroll` does not bubble: caught on its way down
        document.addEventListener('scroll', (e) => e.target.matches?.(STRIP) && setFades(e.target), {capture: true, passive: true});
        // Late loaded (theme) web fonts change the widths of the tabs
        document.fonts.ready.then(layoutAll);
        // Strips loaded later (pjax, dialogs) too; observing a strip again changes nothing
        require('ui.additions').register('ui.tabs', STRIP, ($match) => {
            $match.each((i, strip) => observer.observe(strip));
        });
    };

    module.export({
        init: init,
    });
});
