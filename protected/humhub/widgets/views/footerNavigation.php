<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\helpers\Html;
use humhub\widgets\menu\MenuLink;
use humhub\widgets\LanguageChooser;
use humhub\widgets\PoweredBy;

/** @var \humhub\components\View $this */
/** @var MenuLink[] $entries */
/** @var array $options */
/** @var \humhub\widgets\FooterMenu $menu */

?>

<div class="text-center footer-nav footer-nav-default">
    <small>
        <?php foreach ($entries as $k => $entry): ?>
            <?php if ($entry instanceof MenuLink): ?>
                <?= Html::a($entry->getLink()->encodeLabel ? Html::encode($entry->getLabel()) : $entry->getLabel(), $entry->getUrl(), $entry->getHtmlOptions()); ?>

                <?php if (!PoweredBy::isHidden() || array_key_last($entries) !== $k): ?>
                    &nbsp;&middot;&nbsp;
                <?php endif; ?>
            <?php endif; ?>
        <?php endforeach; ?>

        <?= PoweredBy::widget() ?>
    </small>
</div>
<div class="text-center">
    <?= LanguageChooser::widget() ?>
</div>
<br/>
