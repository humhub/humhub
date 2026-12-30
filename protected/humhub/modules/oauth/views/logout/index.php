<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\oauth\models\Client;
use humhub\widgets\SiteLogo;

/** @var View $this */
/** @var Client|null $client */

$this->pageTitle = Yii::t('OauthModule.base', 'Sign out');
?>

<div id="oauth-logout" class="container container-login">
    <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>
    <br>

    <div class="card content-card mb-4">
        <div class="card-header">
            <h1 class="card-title">
                <strong><?= Yii::t('OauthModule.base', 'Sign out of {name}?', ['name' => Html::encode(Yii::$app->name)]) ?></strong>
            </h1>
        </div>
        <div class="card-body">
            <?php if ($client !== null): ?>
                <p><?= Yii::t('OauthModule.base', '{app} asks to sign you out.', ['app' => Html::encode($client->name)]) ?></p>
            <?php endif; ?>

            <?= Html::beginForm(['/oauth/logout/confirm']) ?>
                <?= Html::submitButton(Yii::t('OauthModule.base', 'Sign out'), [
                    'name' => 'decision', 'value' => 'sign-out', 'class' => 'btn btn-primary w-100',
                ]) ?>
                <?= Html::submitButton(Yii::t('OauthModule.base', 'Stay signed in'), [
                    'name' => 'decision', 'value' => 'stay', 'class' => 'btn btn-light w-100 mt-2',
                ]) ?>
            <?= Html::endForm() ?>
        </div>
    </div>
</div>
