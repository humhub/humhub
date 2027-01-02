<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\forms\Registration;
use humhub\modules\user\widgets\AuthChoice;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\LanguageChooser;
use humhub\widgets\SiteLogo;

/** @var View $this */
/**
 * @var Registration $hForm
 * @var bool $hasAuthClient
 * @var bool $showRegistrationForm
 */

$this->pageTitle = Yii::t('UserModule.auth', 'Create Account');
?>

<div id="user-registration" class="container container-registration">
    <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>
    <br/>
    <div id="create-account-form" class="card content-card"
         data-has-auth-client="<?= $hasAuthClient ? '1' : '0' ?>">
        <div class="card-header">
            <h1 class="card-title"><?= Yii::t('UserModule.auth', '<strong>Account</strong> registration') ?></h1>
        </div>
        <div class="card-body">
            <?php if (!$hasAuthClient && AuthChoice::hasClients()): ?>
                <?= AuthChoice::widget(['showOrDivider' => $showRegistrationForm]) ?>
            <?php endif; ?>

            <?php if ($showRegistrationForm): ?>
                <?php $form = ActiveForm::begin(['id' => 'registration-form', 'enableClientValidation' => false]); ?>
                <?= Html::hiddenInput('ChooseLanguage[language]', Yii::$app->language) ?>
                <?= $hForm->render($form); ?>
                <?php ActiveForm::end(); ?>
            <?php endif; ?>
        </div>
    </div>

    <?= LanguageChooser::widget(['vertical' => true]) ?>
</div>

<script <?= Html::nonce() ?>>
    $(function () {
        // set cursor to login field
        $('#User_username').focus();

        // set user time zone val
        $('#user-time_zone').val(Intl.DateTimeFormat().resolvedOptions().timeZone);
    })
</script>
