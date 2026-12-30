<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\assets\SearchAsset;
use humhub\helpers\Html;
use humhub\interfaces\MetaSearchProviderInterface;
use humhub\widgets\Icon;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\bootstrap\Link;
use humhub\widgets\MetaSearchProviderWidget;
use yii\web\View;

/** @var View $this */
/** @var array $options */
/** @var MetaSearchProviderInterface[] $providers */

SearchAsset::register($this);
?>
<?= Html::beginTag('li', $options) ?>
<?= Link::to()
    ->icon('search')
    ->id('search-menu')
    ->action('menu')
    ->options([
        'data-bs-toggle' => 'dropdown',
        'role' => 'button',
        'aria-controls' => 'dropdown-search',
        'aria-label' => Yii::t('base', 'Search'),
    ])
    ->cssClass('nav-link dropdown-toggle') ?>
<div id="dropdown-search" class="dropdown-menu">
    <div>
        <div class="dropdown-header">
            <div class="arrow"></div>
            <?= Yii::t('base', 'Search') ?>
            <?= Html::button(Icon::get('close'), [
                'id' => 'dropdown-search-close',
                'aria-label' => Yii::t('base', 'Close'),
                'data-bs-toggle' => 'tooltip',
                'data-bs-title' => Yii::t('base', 'Close'),
            ]) ?>
        </div>
    </div>
    <div class="dropdown-search-form" role="search">
        <?= Button::light()
            ->icon('search')
            ->action('search')
            ->options(['aria-label' => Yii::t('base', 'Search')])
            ->cssClass('dropdown-search-button')
            ->loader(false) ?>
        <?= Html::input('text', 'keyword', '', [
            'class' => 'dropdown-search-keyword form-control',
            'autocomplete' => 'off',
            'aria-label' => Yii::t('base', 'Search'),
        ]) ?>
    </div>
    <ul class="dropdown-search-list d-none">
        <?php foreach ($providers as $provider) : ?>
            <?= MetaSearchProviderWidget::widget(['provider' => $provider]) ?>
        <?php endforeach; ?>
    </ul>
    <?php /* The result counts of the providers, read out once they are in (`ui.search`) */ ?>
    <div class="dropdown-search-status visually-hidden" role="status"></div>
</div>
<?= Html::endTag('li') ?>
