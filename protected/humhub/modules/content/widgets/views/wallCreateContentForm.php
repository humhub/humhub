<?php

use humhub\components\View;
use humhub\modules\content\assets\ContentFormAsset;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\widgets\WallCreateContentForm;
use humhub\modules\content\widgets\WallCreateContentMenu;
use humhub\modules\space\models\Space;
use yii\helpers\Url;
use humhub\widgets\form\ActiveForm;

/** @var View $this */
/** @var WallCreateContentForm $wallCreateContentForm */
/** @var int $defaultVisibility */
/** @var ContentContainerActiveRecord $contentContainer */

ContentFormAsset::register($this);

$this->registerJsConfig('content.form', [
    'defaultVisibility' => $defaultVisibility,
    'disabled' => ($contentContainer instanceof Space && $contentContainer->isArchived()),
    'redirectToContentContainerUrl' => Url::to(['/content/content/redirect-to-content-container', 'contentId' => 'the-content-id']),
]);
?>

<?php if (WallCreateContentMenu::canCreateEntry($contentContainer, 'form')) : ?>
    <div class="card content-card clearfix">
        <div class="card-body content-form-body" id="contentFormBody<?= $wallCreateContentForm->isModal ? 'Modal' : '' ?>" style="display:none;"
             data-action-component="content.form.CreateForm">
            <?php $form = ActiveForm::begin(['acknowledge' => true]); ?>

            <?= $wallCreateContentForm->renderActiveForm($form) ?>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
<?php endif; ?>
