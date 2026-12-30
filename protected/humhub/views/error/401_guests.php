<?php

use humhub\helpers\Html;
use humhub\widgets\FooterMenu;
use yii\helpers\Url;

/** @var \humhub\components\View $this */
/** @var string $message */
?>
<div class="container">
    <div class="card content-card content-card-danger">
        <div class="card-header">
            <div class="card-title"><?= Yii::t('error', "<strong>Login</strong> required"); ?></div>
        </div>
        <div class="card-body">

            <h1 class="h6 fw-bold"><?= Html::encode($message); ?></h1>
            <hr>
            <button class="btn btn-accent" data-action-click="ui.modal.load"
                    data-action-url="<?= Url::to(Yii::$app->user->loginUrl) ?>" data-ui-loader>
                <?= Yii::t('base', 'Login') ?>
            </button>
            <button data-action-click="client.back" class="btn btn-primary float-end" data-ui-loader>
                <?= Yii::t('base', 'Back'); ?>
            </button>
        </div>
    </div>

    <?= FooterMenu::widget(); ?>

</div>
