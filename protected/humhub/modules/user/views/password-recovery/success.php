<?php

use humhub\components\View;
use humhub\modules\user\components\MaintenanceModeGate;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\SiteLogo;

/** @var View $this */

$this->pageTitle = Yii::t('UserModule.auth', 'Password recovery');

// During maintenance only the admin login form leads back into the platform
$loginRoute = MaintenanceModeGate::isActive() ? ['/user/auth/login', 'maintenanceAdmin' => 1] : ['/user/auth/login'];
?>
<div id="user-password-recovery-success" class="container container-password">
    <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>
    <br>

    <div class="card content-card">
        <div class="card-header">
            <h1 class="card-title"><strong><?= Yii::t('UserModule.auth', 'Password recovery') ?></strong></h1>
        </div>
        <div class="card-body">
            <p><?= Yii::t('UserModule.auth', 'If a user account associated with this email address exists, further instructions will be sent to you by email shortly.') ?></p>
            <br>
            <?= Button::light(Yii::t('UserModule.auth', 'Back'))
                ->link($loginRoute)
                ->cssClass('w-100')
                ->pjax(false) ?>
        </div>
    </div>
</div>
