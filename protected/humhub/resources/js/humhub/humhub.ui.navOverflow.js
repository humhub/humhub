/**
 * Navs that stay on one line (`.nav.nav-overflow`, see docs/ui/nav-overflow.md): the entries that don't fit move, from
 * the end, into the "more" menu that ends the list (`.nav-overflow-more`, `humhub\widgets\menu\MoreMenu`); the active
 * entry stays. On a touch screen the list scrolls sideways instead, unless it has `.nav-overflow-no-scroll`.
 *
 * @since 1.20
 */
humhub.module('ui.navOverflow', function (module, require, $) {
    const LIST = '.nav-overflow';

    // A touch screen drags a scrolling list; a mouse has neither a scrollbar to see nor a sideways wheel (the media query
    // of `.nav-overflow` in `_nav.scss`)
    const touch = window.matchMedia('(hover: none), (pointer: coarse)');

    // On a touch screen the list scrolls sideways instead of the "more" menu
    const scrolls = (list) => touch.matches && !list.matches('.nav-overflow-no-scroll');

    // A list that scrolls fades out at each edge with entries behind it (`scrollLeft` is negative right to left)
    const setFades = function (list) {
        const behind = list.scrollWidth - list.clientWidth, at = Math.abs(list.scrollLeft);
        list.classList.toggle('has-start-fade', scrolls(list) && at > 1);
        list.classList.toggle('has-end-fade', scrolls(list) && at < behind - 1);
    };

    // An entry becomes a menu item (`.dropdown-item`, for Bootstrap's arrow keys) and back
    const setInMenu = (li, inMenu) => $(li).toggleClass('nav-item', !inMenu).children('a')
        .toggleClass('nav-link', !inMenu).toggleClass('dropdown-item', inMenu);

    const layout = function (list) {
        const more = list.querySelector(':scope > .nav-overflow-more');
        if (!more) {
            return; // A theme's own view without the menu
        }

        const menu = more.querySelector(':scope > .dropdown-menu');
        const toggle = more.querySelector(':scope > [data-bs-toggle]');
        const box = list.parentElement;
        const focused = list.contains(document.activeElement) ? document.activeElement : null;
        // The entries in their original order, kept once: the active entry stays, so the menu alone doesn't give it back
        if (!$(list).data('navOverflow')) {
            $(list).data('navOverflow', $(list).children().not(more).get());
        }
        const entries = $(list).data('navOverflow');
        // The box too: a theme may let the list grow to its content (`min-width: min-content`)
        const overflows = () => list.scrollWidth > list.clientWidth || box.scrollWidth > box.clientWidth;

        bootstrap.Dropdown.getInstance(toggle)?.hide();

        // All back in their order (from the end: the next one is in place), without moving what already is
        for (let i = entries.length - 1; i >= 0; i--) {
            if (entries[i].parentNode !== list) {
                setInMenu(entries[i], false);
                list.insertBefore(entries[i], entries[i + 1] || more);
            }
        }

        // Only a row moves entries: a list in a column (a section menu from lg up) keeps them all, even when a long
        // label is wider than a narrow column
        const column = getComputedStyle(list).flexDirection.startsWith('column');
        more.hidden = column || scrolls(list) || !overflows();
        for (let i = entries.length - 1; i >= 0 && !more.hidden && overflows(); i--) {
            if ($(entries[i]).children().length === 1 && $(entries[i]).children('a:not(.active)').length) {
                setInMenu(entries[i], true);
                menu.prepend(entries[i]);
            }
        }
        more.hidden = !menu.children.length;

        // A list that scrolls shows its active entry, clear of the fades (`scroll-padding-inline`)
        const active = scrolls(list) && list.querySelector(':scope > .nav-item > .active');
        if (active) {
            const a = active.getBoundingClientRect(), l = list.getBoundingClientRect();
            const pad = parseFloat(getComputedStyle(list).scrollPaddingInlineStart) || 0;
            list.scrollLeft += Math.max(0, a.right + pad - l.right) - Math.max(0, l.left + pad - a.left);
        }
        setFades(list);

        // A moved element loses the focus: back to it, or to the toggle of the closed menu it is in now
        if (focused && document.activeElement !== focused) {
            (menu.contains(focused) ? toggle : focused).focus();
        }
    };

    const layoutAll = () => document.querySelectorAll(LIST).forEach(layout);

    // Fires once when observing starts, then on every size change of a list's box (a list in a column, from a
    // breakpoint up, gets all its entries back); a removed box reports a last time
    const observer = new ResizeObserver((entries) => entries.forEach(({target}) => {
        if (target.isConnected) {
            target.querySelectorAll(':scope > ' + LIST).forEach(layout);
        } else {
            observer.unobserve(target);
        }
    }));

    const init = function () {
        touch.addEventListener('change', layoutAll);
        // `scroll` does not bubble: caught on its way down
        document.addEventListener('scroll', (e) => e.target.matches?.(LIST) && setFades(e.target), {capture: true, passive: true});
        // Late loaded (theme) web fonts change the widths of the entries
        document.fonts.ready.then(layoutAll);
        // Lists loaded later (pjax, dialogs) too; observing a box again changes nothing
        require('ui.additions').register('ui.navOverflow', LIST, ($match) => {
            $match.each((i, list) => observer.observe(list.parentElement));
        });
    };

    module.export({
        init: init,
        // After a change of the active entry (`ui.navigation`): the new one comes back into the list
        layout: layout,
    });
});
