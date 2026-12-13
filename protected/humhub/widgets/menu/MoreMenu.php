<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets\menu;

use humhub\components\Widget;
use humhub\helpers\Html;
use humhub\widgets\Icon;
use Yii;

/**
 * The "more" menu, the last item of a nav that stays on one line (`ul.nav.nav-overflow`): a Bootstrap dropdown,
 * hidden until `humhub.ui.navOverflow` moves the entries that don't fit into it. See docs/ui/nav-overflow.md.
 *
 * ```php
 * <ul class="nav nav-pills nav-overflow">
 *     <li class="nav-item"><a class="nav-link" href="…">…</a></li>
 *     <?= MoreMenu::widget() ?>
 * </ul>
 * ```
 *
 * @since 1.20
 */
class MoreMenu extends Widget
{
    /**
     * @var string|null the toggle's name, "More" by default
     */
    public ?string $label = null;

    /**
     * @var string the toggle's icon
     */
    public string $icon = 'menu-2';

    /**
     * @var bool whether the label shows below the icon, as in the top bar; otherwise the toggle shows only the icon
     */
    public bool $showLabel = false;

    /**
     * @inheritdoc
     */
    public function run()
    {
        $label = $this->label ?? Yii::t('base', 'More');

        $toggle = Html::button(Icon::get($this->icon) . ($this->showLabel ? Html::encode($label) : ''), array_merge([
            'type' => 'button',
            'class' => 'nav-link',
            'aria-haspopup' => 'menu',
            'aria-expanded' => 'false',
            'data-bs-toggle' => 'dropdown',
            // Placed in the viewport: a list that scrolls sideways, a card or a dialog would cut the menu off
            'data-bs-popper-config' => ['strategy' => 'fixed'],
        ], $this->showLabel ? [] : ['title' => $label, 'aria-label' => $label]));

        return Html::tag('li', $toggle . Html::tag('ul', '', ['class' => 'dropdown-menu dropdown-menu-end']), [
            'class' => 'nav-item nav-overflow-more dropdown',
            'hidden' => true,
        ]);
    }
}
