<?php

use humhub\components\View;
use humhub\helpers\Html;

/** @var View $this */
/** @var string $rootElement */
/** @var array $options */
/** @var string $bodyLayout */
?>

<?= Html::beginTag($rootElement, $options) ?>

<?= $bodyLayout ?>

<?= Html::endTag($rootElement) ?>
