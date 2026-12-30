<?php

use humhub\components\View;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\widgets\stream\StreamEntryOptions;
use humhub\modules\content\widgets\stream\StreamEntryWidget;
use humhub\modules\post\models\Post;
use humhub\modules\content\assets\StreamAsset;

/** @var View $this */
/** @var Post $post */
/** @var ContentContainerActiveRecord $contentContainer */
/** @var StreamEntryOptions $renderOptions */

StreamAsset::register($this);
?>

<div data-action-component="stream.SimpleStream">
    <?= StreamEntryWidget::renderStreamEntry($post, $renderOptions) ?>
</div>


