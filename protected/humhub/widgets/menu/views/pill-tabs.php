<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\components\View;
use humhub\helpers\Html;
use humhub\widgets\Icon;
use humhub\widgets\menu\MenuEntry;
use humhub\widgets\menu\MenuLink;
use humhub\widgets\menu\PillTabs;

/** @var View $this */
/** @var PillTabs $menu */
/** @var MenuEntry[] $entries */
/** @var array $options */
?>
<?= Html::beginTag('nav', $options) ?>
    <?= Html::beginTag('ul', ['class' => ['nav', 'nav-pills', $menu->variant === PillTabs::VARIANT_SECONDARY ? 'nav-pills-secondary' : null]]) ?>
        <?php foreach ($entries as $entry) : ?>
            <?php if ($entry instanceof MenuLink) : ?>
                <?php $entry->appendWaitingDot(); // something waits behind the tab: a dot, the number for screen readers ?>
            <?php endif; ?>
            <li class="nav-item">
                <?php // the entry adds `active` itself ?>
                <?= $entry->render(['class' => 'nav-link']) ?>
            </li>
        <?php endforeach; ?>
        <?php // The tabs that don't fit, moved here by `humhub.ui.tabs` (only with a mouse, see docs/ui/tabs.md) ?>
        <li class="nav-item nav-pills-more dropdown" hidden>
            <?= Html::button(Icon::get('menu-2'), [
                'type' => 'button',
                'class' => 'nav-link',
                'title' => Yii::t('base', 'More tabs'),
                'aria-label' => Yii::t('base', 'More tabs'),
                'aria-haspopup' => 'menu',
                'aria-expanded' => 'false',
                'data-bs-toggle' => 'dropdown',
                // Placed in the viewport: the strip, which scrolls sideways, would cut the menu off
                'data-bs-popper-config' => ['strategy' => 'fixed'],
            ]) ?>
            <ul class="dropdown-menu dropdown-menu-end"></ul>
        </li>
    <?= Html::endTag('ul') ?>
<?= Html::endTag('nav') ?>
