<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\widgets\ArchivedIcon;
use humhub\modules\content\widgets\StateBadge;
use humhub\modules\content\widgets\stream\WallStreamEntryOptions;
use humhub\modules\content\widgets\stream\WallStreamEntryWidget;
use humhub\modules\content\widgets\WallEntryControls;
use humhub\modules\content\widgets\WallEntryIcons;
use humhub\modules\space\models\Space;
use humhub\widgets\Icon;
use humhub\widgets\TimeAgo;

/** @var View&object{context: WallStreamEntryWidget} $this */
/** @var ContentActiveRecord $model */
/** @var string $headImage */
/** @var string $permaLink */
/** @var string $title */
/** @var WallStreamEntryOptions $renderOptions */

$container = $model->content->container;
?>

<div class="stream-entry-icon-list">
    <?php if ($model->content->isArchived()) : ?>
        <?= ArchivedIcon::getByModel($model) ?>
    <?php elseif ($renderOptions->isPinned($model)) : ?>
        <?= Icon::get('map-pin', ['htmlOptions' => ['class' => 'icon-pin']])->tooltip(Yii::t('ContentModule.base', 'Pinned'))->focusable() ?>
    <?php endif; ?>
    <?= StateBadge::widget(['model' => $model]); ?>
</div>

<!-- since v1.2 -->
<div class="stream-entry-loader"></div>

<!-- start: show wall entry options -->
<?php if (!$renderOptions->isControlsMenuDisabled()) : ?>
    <?= WallEntryControls::widget(['renderOptions' => $renderOptions, 'object' => $model, 'wallEntryWidget' => $this->context]) ?>
<?php endif; ?>
<!-- end: show wall entry options -->


<div class="wall-entry-header-image flex-shrink-0">
    <?= $headImage ?>
</div>

<div class="wall-entry-header-info flex-grow-1">

    <?php // The entry's heading below the page's h1; the line below it is no heading (WCAG 1.3.1) ?>
    <h2 class="h4 mt-0 wall-entry-title" id="<?= Html::encode($this->context->getTitleId()) ?>">
        <?= $title ?>

        <?php if ($renderOptions->isShowContainerInformationInTitle($model)) : ?>
            <span class="viaLink">
                <?= Icon::get('caret-right') ?>
                <?= Html::containerLink($model->content->container) ?>
            </span>
        <?php endif; ?>
    </h2>

<?php
// The parts of the line, joined by a separator: a part with nothing to show is left out with its separator
$metaParts = [];

$containerLinkOptions = ['class' => 'wall-entry-container-link link-accent'];
$showAuthor = $renderOptions->isShowAuthorInformationInSubHeadLine($model);
$origin = [];
if ($showAuthor) {
    $origin[] = Html::containerLink($model->content->createdBy, $containerLinkOptions);
}
// Without the author, only a Space is named here
if ($renderOptions->isShowContainerInformationInSubTitle($model) && ($showAuthor || $container instanceof Space)) {
    $origin[] = Html::containerLink($container, $containerLinkOptions);
}
if ($origin !== []) {
    $metaParts[] = implode(' ' . Icon::get('caret-right') . ' ', $origin);
}

$metaParts[] = '<a href="' . $permaLink . '">'
    . TimeAgo::widget(['timestamp' => $model->content->created_at, 'titlePrefixInfo' => Yii::t('ContentModule.base', 'Created at:') . ' '])
    . '</a>';

// A module may remove all the icons
$icons = WallEntryIcons::widget(['object' => $model, 'renderOptions' => $renderOptions]);
if ($icons !== '') {
    $metaParts[] = $icons;
}
?>

    <div class="h5 wall-entry-meta">
        <?= implode(' <span aria-hidden="true">&middot;</span> ', $metaParts) ?>
    </div>
</div>
