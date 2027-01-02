<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\Password;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\SiteLogo;
use yii\helpers\Url;

/** @var View $this */
/** @var Password $model */

$this->pageTitle = Yii::t('UserModule.auth', 'Change password');
?>
<div id="user-must-change-password" class="container container-password">
    <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>
    <br>

    <div id="must-change-password-form" class="card content-card">
        <div class="card-header"><div class="card-title"><?= Yii::t('UserModule.auth', '<strong>Change</strong> Password'); ?></div></div>
        <div class="card-body">

            <?php $form = ActiveForm::begin(); ?>

            <p><?= Yii::t('UserModule.auth', 'Due to security reasons you are required to change your password in order to access the platform.'); ?></p>

            <?php if ($model->isAttributeSafe('currentPassword')): ?>
                <?= $form->field($model, 'currentPassword')->passwordInput(['maxlength' => 45]); ?>
                <hr>
            <?php endif; ?>

            <?= $form->field($model, 'newPassword')->passwordInput(['maxlength' => 45]); ?>
            <?= $form->field($model, 'newPasswordConfirm')->passwordInput(['maxlength' => 45]); ?>

            <?= Button::light(Yii::t('UserModule.auth', 'Log out'))->link(Url::toRoute('/user/auth/logout'), false)->options(['data-method' => 'POST']) ?>
            <?= Button::primary(Yii::t('UserModule.auth', 'Confirm'))->submit() ?>

            <?php ActiveForm::end(); ?>

        </div>
    </div>
</div>

<script <?= Html::nonce() ?>>
    $(function () {
        // set cursor to current password field
        $('#password-currentpassword').focus();
    });
</script>
