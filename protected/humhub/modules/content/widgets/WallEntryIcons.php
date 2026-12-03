<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\widgets;

use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\widgets\stream\WallStreamEntryOptions;
use humhub\widgets\BaseStack;

/**
 * The icons of a wall entry's header line, after the core ones (updated, visibility, hidden,
 * comments locked) in `.wall-entry-icons`. A module adds an icon or a small badge of its own in
 * an `EVENT_INIT` handler:
 *
 * ```php
 * public static function onWallEntryIconsInit($event)
 * {
 *     $event->sender->addWidget(SelectedIcon::class, ['content' => $event->sender->object->content], ['sortOrder' => 100]);
 * }
 * ```
 *
 * An item renders one inline element (e.g. `Icon::get(...)->tooltip(...)`, or a link around it
 * with an `aria-label`), or an empty string where it has nothing to show.
 *
 * @since 1.20
 */
class WallEntryIcons extends BaseStack
{
    /**
     * @var ContentActiveRecord the record of the wall entry
     */
    public $object;

    /**
     * @var WallStreamEntryOptions|null the render options of the wall entry
     */
    public $renderOptions;
}
