<?php

use humhub\helpers\Html;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;
use yii\base\Model;

/**
 * One image upload field with preview, upload and delete buttons
 *
 * @var ActiveForm $form
 * @var Model $model
 * @var string $attribute the form attribute, also the name of the file input
 * @var string $key the id part of the elements, as used by humhub.admin.js
 * @var string $url the current image, empty if none
 * @var bool $exists
 * @var string $changeAction
 * @var string $deleteAction
 * @var string $deleteImage the image parameter of `/admin/appearance/delete-image`
 * @var string $uploadLabel the name of the upload button, e.g. "Upload logo"
 * @var string $deleteLabel the name of the remove button, e.g. "Remove logo"
 */
?>
<div class="bg-light p-3 mt-2">
    <?= $form->field($model, $attribute)->fileInput([
        'id' => 'admin-' . $key . '-file-upload',
        'data-action-change' => $changeAction,
        'class' => 'd-none',
        'name' => $attribute . '[]',
    ]) ?>
    <div class="image-upload-container image-upload-static" id="<?= $key ?>-upload" style="min-height:40px">
        <?= Html::tag('img', '', [
            'src' => $url ?: null,
            'alt' => $model->getAttributeLabel($attribute),
            'id' => $key . '-image',
            'class' => 'rounded' . ($url === '' ? ' d-none' : ''),
            'style' => 'max-height:40px',
        ]) ?>

        <div class="image-upload-buttons" id="<?= $key ?>-upload-buttons">
            <?= Button::accent()
                ->id('admin-' . $key . '-upload-button')
                ->icon('cloud-upload')
                ->tooltip($uploadLabel)
                ->sm()
                ->loader(false) ?>

            <?= Button::danger()
                ->id('admin-delete-' . $key . '-image')
                ->icon('remove')
                ->action($deleteAction, ['/admin/appearance/delete-image', 'image' => $deleteImage])
                ->tooltip($deleteLabel)
                ->cssClass($exists ? '' : 'd-none')
                ->sm()
                ->loader(false) ?>
        </div>
    </div>
</div>
