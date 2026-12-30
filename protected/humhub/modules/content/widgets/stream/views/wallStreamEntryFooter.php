<?php

use humhub\components\View;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\widgets\stream\WallStreamEntryOptions;
use humhub\modules\content\widgets\WallEntryAddons;

/** @var View $this */
/** @var ContentActiveRecord $model */
/** @var WallStreamEntryOptions $renderOptions */

?>

<?php if (!$renderOptions->isAddonsDisabled()) : ?>
    <div class="stream-entry-addons clearfix">
        <?= WallEntryAddons::widget(['object' => $model, 'renderOptions' => $renderOptions]) ?>
    </div>
<?php endif; ?>
