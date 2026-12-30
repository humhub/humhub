<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\assets\StreamAsset;
use humhub\widgets\bootstrap\Badge;
use humhub\widgets\bootstrap\Button;

/** @var View $this */
/** @var string $filterNav */
/** @var ContentContainerActiveRecord $contentContainer */
/** @var array $options */

StreamAsset::register($this);

?>

<?php if ($contentContainer && $contentContainer->isArchived()) : ?>
    <?= Badge::warning(Yii::t('ContentModule.base', 'Archived'))
        ->left()
        ->style('margin-top:10px;') ?>
<?php endif; ?>

<!-- Stream filter section -->
<?= $filterNav ?>

<!-- Stream content -->
<?= Html::beginTag('div', $options) ?>

<!-- DIV for a normal wall stream -->
<div class="s2_stream">
    <div class="back_button_holder" style="display:none">
        <?= Button::primary(Yii::t('ContentModule.base', 'Back to stream'))->action('init')->loader(false)->sm(); ?>
    </div>
    <div class="s2_streamContent" data-stream-content role="feed" aria-label="<?= Html::encode(Yii::t('ContentModule.base', 'Stream')) ?>"></div>
</div>

<?= Html::endTag('div') ?>

<!-- show "Load More" button on mobile devices -->
<div class="col-lg-12 text-center d-lg-none">
    <?= Button::primary(Yii::t('ContentModule.base', 'Load more'))
        ->id('btn-load-more')
        ->action('loadMore', null, '#' . $options['id'])
        ->lg() ?>
    <br/><br/>
</div>
