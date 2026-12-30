<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\helpers\Html;
use humhub\modules\marketplace\models\Licence;

/** @var Licence $licence */
?>
<div class="d-flex flex-wrap">
    <div class="pe-3 mb-3">
        <?= Html::img(Yii::$app->assetManager->getPublishedUrl('@humhub/resources') . '/img/hh_professional.png', ['class' => 'hh-about-logo rounded-1']) ?>
    </div>
    <div class="mb-3 flex-grow-1">
        <h3 class="card-title">HumHub Professional Edition - SaaS</h3>
        <div class="text-muted"><?= Yii::t('MarketplaceModule.base', 'Version:') . ' ' . Html::encode(Yii::$app->version) ?></div>
        <?php if (!empty($licence->licencedTo)) : ?>
            <div class="text-muted"><?= Yii::t('MarketplaceModule.base', 'Licensed to:') . ' ' . Html::encode($licence->licencedTo) ?></div>
        <?php endif; ?>
        <?php if (!empty($licence->maxUsers)) : ?>
            <div class="text-muted"><?= Yii::t('MarketplaceModule.base', 'Max. users:') . ' ' . Html::encode($licence->maxUsers) ?></div>
        <?php endif; ?>
    </div>
</div>