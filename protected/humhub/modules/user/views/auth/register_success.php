<?php

use humhub\components\View;
use humhub\modules\user\models\Invite;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\SiteLogo;
use yii\helpers\Url;

/** @var View $this */
/** @var Invite $model */

$this->pageTitle = Yii::t('UserModule.auth', 'Almost there!');
?>

<div id="user-auth-register-success" class="container container-registration">
    <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>
    <br>

    <div class="card content-card">
        <div class="card-header">
            <h1 class="card-title"><strong><?= Yii::t('UserModule.auth', 'Almost there!') ?></strong></h1>
        </div>
        <div class="card-body">
            <p><?= Yii::t('UserModule.auth', 'An email has been sent to {emailAddress}. Please check your inbox to complete the registration.', [
                'emailAddress' => $model->email,
            ]) ?></p>
            <p><?= Yii::t('UserModule.auth', "If you don't see the email, please check your spam folder.") ?></p>
            <?= Button::light(Yii::t('UserModule.auth', 'Back'))
                ->link(Url::home())
                ->cssClass('w-100')
                ->pjax(false) ?>
        </div>
    </div>
</div>
