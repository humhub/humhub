import { focusFirst, isFocusLost } from '../../../vue/focus/handOver.js';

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
    focusFirst(neighbour?.querySelector('.comment-heading a'), neighbour, fallback);
}
