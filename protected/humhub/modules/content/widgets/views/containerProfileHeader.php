<?php

/**
 * Note: Inline styles have been retained for legacy theme compatibility (prior to v1.4)
 */

use humhub\helpers\Html;
use humhub\modules\content\assets\ContainerHeaderAsset;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\file\widgets\Upload;
use humhub\modules\space\models\Space;
use humhub\widgets\BaseImage;
use humhub\widgets\bootstrap\Link;
use humhub\widgets\PageHeader;

/** @var \humhub\components\View $this */
/** @var array $options */
/** @var string $title HTML encoded */
/** @var string $subTitle HTML encoded */
/** @var string $classPrefix */
/** @var bool $canEdit */
/** @var string $coverCropUrl */
/** @var string $imageCropUrl */
/** @var string $coverDeleteUrl */
/** @var string $imageDeleteUrl */
/** @var string $imageUploadUrl */
/** @var string $coverUploadUrl */
/** @var string $headerControlView */
/** @var string $coverUploadName */
/** @var string $imageUploadName */
/** @var ContentContainerActiveRecord $container */

ContainerHeaderAsset::register($this);

// if the default banner image is displaying change padding to the lower image height
$bannerProgressBarPadding = $container->bannerImage->exists() ? '90px 350px' : '50px 350px';
$bannerUpload = Upload::withName($coverUploadName, ['url' => $coverUploadUrl]);

$profileImageUpload = Upload::withName($imageUploadName, ['url' => $imageUploadUrl]);

$profileImageWidth = $container->image->defaultOptions['width'];
$profileImageHeight = $container->image->defaultOptions['height'];
?>

<?= Html::beginTag('div', $options) ?>

<div class="panel-profile-header">

    <div class="image-upload-container profile-banner-image-container">
        <!-- profile image output-->
        <?= Html::img($container->bannerImage, [
            'width => 100%',
            // Without an uploaded banner: the background color of the theme instead of the default image
            'class' => 'img-profile-header-background' . ($container->bannerImage->exists() ? '' : ' img-profile-header-default'),
        ]) ?>

        <!-- show user name and title -->
        <div class="img-profile-data">
            <?php // The page's own title is its h1 if it has one, the name is the context then; the subtitle is no heading ?>
            <?= Html::tag(
                ($this->params[PageHeader::VIEW_PARAM_H1] ?? false) ? 'div' : 'h1',
                Link::to($title)->link($container->getUrl())->encodeLabel(false),
                ['class' => ['h1', $classPrefix]],
            ) ?>
            <?php if ($subTitle !== null && $subTitle !== '') : ?>
                <div class="h2 <?= $classPrefix ?>" data-tooltip="overflow"><?= $subTitle ?></div>
            <?php endif; ?>
        </div>


        <?php if ($canEdit) : ?>
            <div class="image-upload-loader d-none" style="padding:<?= $bannerProgressBarPadding ?>">
                <?= $bannerUpload->progress() ?>
            </div>
        <?php endif; ?>

        <?php if ($canEdit) : ?>
            <?= $this->render('containerProfileImageMenu', [
                'upload' => $bannerUpload,
                'hasImage' => $container->bannerImage->exists(),
                'cropUrl' => $coverCropUrl,
                'deleteUrl' => $coverDeleteUrl,
                'dropZone' => '.profile-banner-image-container',
                'uploadLabel' => Yii::t('ContentModule.base', 'Upload cover image'),
                'editLabel' => Yii::t('ContentModule.base', 'Edit cover image'),
                'deleteLabel' => Yii::t('ContentModule.base', 'Delete cover image'),
                'confirmBody' => $container instanceof Space
                    ? Yii::t('SpaceModule.base', 'Do you really want to delete the Space title image?')
                    : Yii::t('SpaceModule.base', 'Do you really want to delete your title image?'),
            ]) ?>
        <?php endif; ?>
    </div>

    <div class="image-upload-container profile-user-photo-container"
         style="<?= BaseImage::getSizeStyle($profileImageWidth, $profileImageHeight) ?>">

        <?php if ($container->image->exists()) : ?>
            <a data-ui-gallery="spaceHeader"
               href="<?= $container->image->getUrl([]) ?>"
               aria-label="<?= Html::encode($container instanceof Space
                       ? Yii::t('SpaceModule.base', 'View Space image of {name}', ['name' => $container->displayName])
                       : Yii::t('UserModule.base', 'View profile image of {name}', ['name' => $container->displayName])) ?>">
                <?= $container->getProfileImage()->render($profileImageWidth - 10, [
                    'class' => 'img-profile-header-background profile-user-photo',
                    'link' => false,
                    'showSelfOnlineStatus' => true,
                ]) ?>
            </a>
        <?php else : ?>
            <?= $container->getProfileImage()->render($profileImageHeight - 10, ['class' => 'img-profile-header-background profile-user-photo']) ?>
        <?php endif; ?>

        <?php if ($canEdit) : ?>
            <div class="image-upload-loader d-none" style="padding-top: 60px;">
                <?= $profileImageUpload->progress() ?>
            </div>

            <?= $this->render('containerProfileImageMenu', [
                'upload' => $profileImageUpload,
                'hasImage' => $container->image->exists(),
                'deleteUrl' => $imageDeleteUrl,
                'cropUrl' => $imageCropUrl,
                'dropZone' => '.profile-user-photo-container',
                'uploadLabel' => $container instanceof Space
                    ? Yii::t('ContentModule.base', 'Upload Space image')
                    : Yii::t('ContentModule.base', 'Upload profile image'),
                'editLabel' => $container instanceof Space
                    ? Yii::t('ContentModule.base', 'Edit Space image')
                    : Yii::t('ContentModule.base', 'Edit profile image'),
                'deleteLabel' => $container instanceof Space
                    ? Yii::t('ContentModule.base', 'Delete Space image')
                    : Yii::t('ContentModule.base', 'Delete profile image'),
                'confirmBody' => $container instanceof Space
                    ? Yii::t('SpaceModule.base', 'Do you really want to delete the Space image?')
                    : Yii::t('SpaceModule.base', 'Do you really want to delete your profile image?'),
            ]) ?>
        <?php endif; ?>

    </div>
</div>

<?= $this->render($headerControlView, [
    'container' => $container,
]) ?>

<?= Html::endTag('div') ?>
