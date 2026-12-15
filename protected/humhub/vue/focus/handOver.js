/**
 * For a component that removes or renders anew the element holding the keyboard focus and hands the focus on
 * (docs/ui/keyboard.md, "Moving the focus"): the data table, the comment island.
 */

const FOCUSABLE = 'a[href], button, input, select, textarea, [tabindex]';

/**
 * Whether the keyboard focus is lost (on <body> or on a removed element), inside the given element, or still in a
 * dialog that is closing (Bootstrap removes `.show` when it starts to hide), so a component may move it without
 * pulling it away from where the user went meanwhile.
 *
 * @param {Element|null} within the element that is leaving, grabbed before its removal
 * @returns {boolean}
 */
export function isFocusLost(within = null) {
    const active = document.activeElement;
    return !active || active === document.body || !active.isConnected
        || Boolean(within && within.contains(active))
        || Boolean(active.closest('.modal:not(.show)'));
}

/**
 * Focuses the first of the elements that takes the focus: through `humhub.ui.focus` where the legacy runtime is
 * there (it skips a hidden or disabled element), else directly. One that is no control becomes a programmatic focus
 * target (`tabindex="-1"`).
 *
 * @param {...(Element|null|undefined)} elements in the order of preference, empty ones skipped
 * @returns {boolean} whether the focus was moved
 */
export function focusFirst(...elements) {
    return elements.some((element) => element && focusElement(element));
}

function focusElement(element) {
    const focus = window.humhub?.modules?.ui?.focus;
    if (typeof focus?.focus === 'function') {
        return focus.focus(element);
    }
    if (!element.isConnected) {
        return false;
    }
    if (!element.matches(FOCUSABLE)) {
        element.setAttribute('tabindex', '-1');
    }
    element.focus({ preventScroll: true });
    return document.activeElement === element;
}
