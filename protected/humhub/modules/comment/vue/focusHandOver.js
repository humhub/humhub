/**
 * Whether the keyboard focus is lost (on <body> or on a removed element) or inside the given element,
 * so a component may move it without pulling it away from where the user went meanwhile.
 *
 * @param {Element|null} within the element that is leaving, grabbed before its removal
 * @returns {boolean}
 */
export function isFocusLost(within = null) {
    const active = document.activeElement;
    return !active || active === document.body || !active.isConnected
        || Boolean(within && within.contains(active));
}

/**
 * Moves the keyboard focus out of a comment that is being removed, to a neighbouring comment or a
 * fallback, so it does not fall to <body> (docs/ui/keyboard.md, "Moving the focus"). Acts only when
 * the focus was inside the removed entry or is already lost.
 *
 * @param {Element|null} removed the entry root that left (`#comment_<id>`), grabbed before the removal
 * @param {number|null} neighbourId the comment to focus instead
 * @param {Element|null} fallback the element to focus when there is no neighbour
 */
export function handOverFocus(removed, neighbourId, fallback) {
    if (!isFocusLost(removed)) {
        return;
    }

    const neighbour = neighbourId === null ? null : document.getElementById('comment_' + neighbourId);
    const target = (neighbour && (neighbour.querySelector('.comment-heading a') || neighbour)) || fallback;
    if (!target || !target.isConnected) {
        return;
    }

    if (!target.matches('a[href], button, input, select, textarea, [tabindex]')) {
        target.setAttribute('tabindex', '-1');
    }
    target.focus({ preventScroll: true });
}
