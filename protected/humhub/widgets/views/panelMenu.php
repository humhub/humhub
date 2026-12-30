<?php

use humhub\components\View;
use humhub\helpers\Html;

/**
 * @var View $this
 * @var bool $enableCollapseOption
 * @var string $collapseId
 */

?>

<ul data-ui-widget="ui.panel.PanelMenu" data-ui-init class="nav nav-pills preferences">
    <li class="nav-item dropdown">
        <?= Html::a('', '#', [
            'class' => 'nav-link dropdown-toggle',
            'data-bs-toggle' => 'dropdown',
            'aria-label' => Yii::t('base', 'Toggle panel menu'),
            'aria-haspopup' => 'true',
            'aria-expanded' => 'false',
            'role' => 'button',
        ]) ?>

        <ul class="dropdown-menu dropdown-menu-end">
            <?php if ($enableCollapseOption): ?>
                <li>
                    <?= Html::a(Html::tag('span', Yii::t('base', 'Toggle panel'), ['class' => 'visually-hidden']), '#' . $collapseId, [
                        'class' => ['dropdown-item', 'panel-collapse'],
                        'data-bs-toggle' => 'collapse',
                        'aria-controls' => $collapseId,
                        'aria-expanded' => 'false',
                        'aria-label' => Yii::t('base', 'Toggle panel'),
                    ]) ?>
                </li>
            <?php endif; ?>
            <?= $this->context->extraMenus ?>
        </ul>
    </li>
</ul>
