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
 * The status icons of a wall entry's header line (`.wall-entry-icons`). Core's own are entries of
 * the stack: {@see UpdatedIcon} (sortOrder 100), {@see VisibilityIcon} (200), {@see HiddenIcon} (300)
 * and {@see LockCommentsIcon} (400). A module adds an icon of its own, or removes one, in an
 * `EVENT_INIT` handler:
 *
 * ```php
 * public static function onWallEntryIconsInit($event)
 * {
 *     $event->sender->addWidget(SelectedIcon::class, ['content' => $event->sender->object->content], ['sortOrder' => 500]);
 * }
 * ```
 *
 * An entry renders a status icon as core's do, `Icon::get(...)->tooltip($text)->focusable()`, or an
 * empty string where it has nothing to show. Actions belong into the entry's menu ({@see WallEntryControls}).
 *
 * Without any icon to show, the stack renders nothing, and the header line no separator before it.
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

    /**
     * @inheritdoc
     */
    public $seperator = ' ';

    /**
     * @inheritdoc
     */
    public $template = '<div class="wall-entry-icons">{content}</div>';

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        // Before EVENT_INIT, so a module can remove one of them
        $this->addWidget(UpdatedIcon::class, ['model' => $this->object], ['sortOrder' => 100]);
        $this->addWidget(VisibilityIcon::class, ['model' => $this->object], ['sortOrder' => 200]);
        $this->addWidget(HiddenIcon::class, ['model' => $this->object], ['sortOrder' => 300]);
        $this->addWidget(LockCommentsIcon::class, ['model' => $this->object], ['sortOrder' => 400]);

        parent::init();
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        $this->trigger(self::EVENT_RUN);

        $icons = $this->renderWidgets();

        return $icons === '' ? '' : str_replace('{content}', $icons, $this->template);
    }
}
