<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;

/**
 * @var string $acronym
 * @var Space $space
 * @var array $linkOptions
 * @var array $acronymHtmlOptions
 * @var array $imageHtmlOptions
 * @var bool $link
 * @var bool $isDefaultImage
 */
?>

<?php if ($link): ?>
    <?= Html::beginTag('a', $linkOptions) ?>
<?php endif; ?>

<?= Html::beginTag('div', $acronymHtmlOptions) ?>
    <span><?= $acronym ?></span>
<?= Html::endTag('div') ?>
<?= Html::img($space->image->getUrl(), $imageHtmlOptions) ?>

<?php if ($link): ?>
    <?= Html::endTag('a') ?>
<?php endif; ?>
