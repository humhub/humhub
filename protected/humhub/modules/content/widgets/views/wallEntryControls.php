<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\widgets\Icon;
use humhub\widgets\menu\DropdownDivider;
use humhub\widgets\menu\MenuEntry;
use humhub\widgets\menu\WidgetMenuEntry;
use humhub\widgets\menu\DropdownMenu;

/** @var View $this */
/** @var DropdownMenu $menu */
/** @var MenuEntry[] $entries */
/** @var array $options */
?>

<?= Html::beginTag('ul', $options) ?>
<li class="nav-item dropdown">

    <?= Html::a(Icon::get('dots-vertical'), '#', [
        'class' => 'btn btn-ghost btn-icon-only',
        'data-bs-toggle' => 'dropdown',
        'aria-label' => Yii::t('base', 'Toggle stream entry menu'),
        'aria-haspopup' => 'true',
        'aria-expanded' => 'false',
        'role' => 'button',
    ]) ?>

    <ul class="dropdown-menu dropdown-menu-end">
        <?php foreach ($entries as $entry) : ?>
            <?php if (!$entry->isVisible()) : ?>
                <?php continue ?>
            <?php elseif ($entry instanceof WidgetMenuEntry || $entry instanceof DropdownDivider) : ?>
                <?php // Both render their own `<li>`. ?>
                <?= $entry->render() ?>
            <?php else: ?>
                <li>
                    <?= $entry->render(['class' => 'dropdown-item']) ?>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
</li>
<?= Html::endTag('ul') ?>
