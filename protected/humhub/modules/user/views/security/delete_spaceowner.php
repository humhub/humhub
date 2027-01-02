<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\Image;

/** @var View $this */
/** @var Space[] $ownSpaces */

?>
<?php $this->beginContent('@user/views/security/_layout.php') ?>
<strong><?= Yii::t('UserModule.account', 'Your account cannot be deleted!'); ?></strong><br/>
<br/>
<?= Yii::t('UserModule.account', 'You are currently the owner of following Spaces:'); ?><br/>

<div class="hh-list">
    <?php foreach ($ownSpaces as $space): ?>
        <div class="d-flex">
            <div class="flex-shrink-0 me-2">
                <?= Image::widget(['space' => $space, 'width' => 38, 'link' => true]); ?>
            </div>
            <div class="flex-grow-1">
                <h4 class="mt-0 mb-1 fs-6"><?= Html::containerLink($space); ?></h4>
                <?= Yii::t('SpaceModule.base', '{count} members', ['count' => $space->getMemberships()->count()]); ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<br/>

<strong><?= Yii::t('UserModule.account', 'You must transfer ownership or delete these Spaces before you can delete your account.'); ?></strong>
<br/>
<br/>
<?php $this->endContent(); ?>
