<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\Invite;
use humhub\modules\user\widgets\AuthChoice;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\form\CaptchaField;
use humhub\widgets\SiteLogo;

/** @var View $this */
/**
 * @var Invite $invite
 * @var bool $showAuthClients
 * @var bool $showRegistrationForm
 */

$this->pageTitle = Yii::t('UserModule.auth', 'Create Account');
?>

<div id="user-registration-by-link" class="container container-registration">
    <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>
    <br/>
    <div id="create-account-form" class="card content-card"
         data-has-auth-client="0">
        <div class="card-header">
            <h1 class="card-title"><?= Yii::t('UserModule.auth', '<strong>Account</strong> registration') ?></h1>
        </div>
        <div class="card-body">
            <?php if ($showAuthClients && AuthChoice::hasClients()): ?>
                <?= AuthChoice::widget(['showOrDivider' => $showRegistrationForm]) ?>
            <?php endif; ?>

            <?php if (Yii::$app->session->hasFlash('error')): ?>
                <div class="alert alert-danger" role="alert">
                    <?= Yii::$app->session->getFlash('error') ?>
                </div>
            <?php endif; ?>

            <?php if ($showRegistrationForm): ?>
                <?php $form = ActiveForm::begin(['id' => 'registration-form']); ?>
                <?= $form->field($invite, 'email')->input('email', ['id' => 'register-email', 'autocomplete' => 'email']); ?>
                <?php if ($invite->showCaptureInRegisterForm()) : ?>
                    <?= $form->field($invite, 'captcha')
                        ->widget(CaptchaField::class, ['showOnFocusElement' => '#register-email'])
                        ->label(false) ?>
                <?php endif; ?>

                <?= Html::submitButton(Yii::t('UserModule.auth', 'Register'), ['class' => 'btn btn-primary', 'data-ui-loader' => '']); ?>

                <?php ActiveForm::end(); ?>
            <?php endif; ?>
        </div>
    </div>

    <?= humhub\widgets\LanguageChooser::widget(['vertical' => true]); ?>
</div>
