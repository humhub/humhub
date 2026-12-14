<?php

/**
 * A section menu view of its own, without the heading, for MoreMenuTest
 */

use humhub\helpers\Html;

/* @var $entries humhub\widgets\menu\MenuEntry[] */
/* @var $options array */
?>
<?= Html::beginTag('nav', $options) ?><ul class="nav nav-overflow"><?php foreach ($entries as $entry) : ?><li class="nav-item"><?= $entry->render(['class' => 'nav-link']) ?></li><?php endforeach; ?></ul><?= Html::endTag('nav') ?>
