<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets\menu;

/**
 * The menu of a space or a profile next to its pages (`space\widgets\Menu`, `user\widgets\ProfileMenu`): a
 * {@see SectionMenu} that marks the active entry with the accent bar at its start (`.left-navigation`).
 *
 * @since 1.4
 */
abstract class LeftNavigation extends SectionMenu
{
    /**
     * @var string|null the title, which may hold markup ("<strong>Space</strong> menu"): shown as text, as
     * {@see SectionMenu::$title}, which wins when set
     */
    public $panelTitle;

    /**
     * @inheritdoc
     */
    protected function getViewParams()
    {
        // Here, after `EVENT_RUN`: a handler may still set the title
        $this->title ??= $this->panelTitle === null ? null : trim(strip_tags($this->panelTitle));

        return parent::getViewParams();
    }

    /**
     * @inheritdoc
     */
    public function getAttributes()
    {
        return [
            'class' => 'card section-menu left-navigation',
        ];
    }
}
