<?php

use humhub\helpers\Html;
use humhub\widgets\Icon;

/** @var string $label */
/** @var string $input */
/** @var array $options */

?>

<?= Html::beginTag('span', $options) ?>
<?= Icon::get('cloud-upload') ?> <?= $label ?>
<?= $input ?>
<?= Html::endTag('span') ?>
