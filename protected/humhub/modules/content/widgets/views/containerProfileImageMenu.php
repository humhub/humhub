<?php

use humhub\components\View;
use humhub\modules\file\widgets\Upload;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\modal\ModalButton;

/** @var View $this */
/** @var Upload $upload */
/** @var string $cropUrl */
/** @var string $deleteUrl */
/** @var string $hasImage */
/** @var string|null $confirmBody */
/** @var string|null $dropZone */
/** @var string|null $uploadLabel the name of the upload button, e.g. "Upload cover image" */
/** @var string|null $editLabel the name of the edit button */
/** @var string|null $deleteLabel the name of the delete button */

$dropZone ??= null;

$confirmBody ??= null;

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
