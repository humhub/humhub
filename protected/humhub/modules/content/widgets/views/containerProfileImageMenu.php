<?php

use humhub\components\View;
use humhub\modules\file\widgets\Upload;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\modal\ModalButton;

/* @var $this View */
/* @var $upload Upload */
/* @var $cropUrl string */
/* @var $deleteUrl string */
/* @var $hasImage string */
/* @var $confirmBody string */
/* @var $dropZone string */
/* @var $uploadLabel string the name of the upload button, e.g. "Upload cover image" */
/* @var $editLabel string the name of the edit button */
/* @var $deleteLabel string the name of the delete button */

if (!isset($dropZone)) {
    $dropZone = null;
}

if (!isset($confirmBody)) {
    $confirmBody = null;
}

// The names say which image the buttons act on; a view that does not pass them keeps the generic ones
$uploadLabel ??= Yii::t('base', 'Upload');
$editLabel ??= Yii::t('base', 'Edit');
$deleteLabel ??= Yii::t('base', 'Delete');
?>

<div class="image-upload-buttons">

    <?= $upload->button([
        'cssButtonClass' => 'btn btn-accent btn-sm btn-icon-only profile-image-upload',
        'tooltip' => $uploadLabel,
        'dropZone' => $dropZone,
        // The button is a <span role="button" tabindex="0"> (`UploadButton`), Enter and Space come from
        // the action framework (humhub.action.js). An icon only: the tooltip is its name
        'buttonOptions' => ['aria-label' => $uploadLabel],
        'options' => ['class' => 'profile-upload-input']]) ?>

    <?= ModalButton::accent()
        ->sm()
        ->load($cropUrl)
        ->icon('edit')
        ->tooltip($editLabel)
        ->cssClass('profile-image-edit profile-image-crop' . ($hasImage ? '' : ' d-none')) ?>

    <?= Button::danger()
        ->icon('remove')
        ->tooltip($deleteLabel)
        ->action('delete', $deleteUrl)
        ->sm()
        ->loader(false)
        ->cssClass('profile-image-edit profile-image-delete' . ($hasImage ? '' : ' d-none'))
        ->confirm(
            Yii::t('SpaceModule.base', '<strong>Confirm</strong> image deletion'),
            $confirmBody,
            Yii::t('SpaceModule.base', 'Delete'),
            Yii::t('SpaceModule.base', 'Cancel'),
        ) ?>
</div>
