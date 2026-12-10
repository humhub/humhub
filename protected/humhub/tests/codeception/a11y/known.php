<?php

declare(strict_types=1);

/**
 * Known violations of the accessibility checks (A11yCest): reported apart from new ones, and no failure with
 * `HUMHUB_A11Y=fail`. Each entry names the axe rule, a part of the element's selector and why it is known (the
 * planned fix, or why it is accepted), optionally the modes it is known in (`light`, `dark`, `light-hc`, `dark-hc`;
 * all by default): the same violation in another mode is new. An entry is removed with its fix.
 *
 * @see docs/develop/intro-testing.md
 */

return [
    // WCAG 2.5.8: targets below 24 × 24px
    ['rule' => 'target-size', 'target' => '[data-contentcontainer-id=',
        'reason' => '2.5.8: the author link in a stream entry\'s header is 19px high'],
    ['rule' => 'target-size', 'target' => '#search-menu',
        'reason' => '2.5.8: the search toggle beside the open account menu'],

    // WCAG 2.5.3, accepted: the initials of a space stand in for its picture (an uploaded image shows no text), they
    // are no label. axe counts them as visible text, although they are aria-hidden. The name shows as a tooltip
    ['rule' => 'label-content-name-mismatch', 'target' => '#space-menu',
        'reason' => '2.5.3, accepted: the space menu\'s button shows the picture of the space (initials), named "My Spaces" (tooltip)'],
    ['rule' => 'label-content-name-mismatch', 'target' => 'a[aria-label="Space ',
        'reason' => '2.5.3, accepted: a space image link shows the picture of the space (initials), named by the space (tooltip)'],
    ['rule' => 'label-content-name-mismatch', 'target' => 'a[href$="space-',
        'reason' => '2.5.3, accepted: a space image link shows the picture of the space (initials), named by the space (tooltip)'],
];
