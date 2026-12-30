<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\helpers\Html;
use humhub\widgets\menu\MenuLink;

/** @var \humhub\components\View $this */
/** @var MenuLink[] $entries */
/** @var array $options */
/** @var \humhub\widgets\FooterMenu $menu */


/**
 * NOTE: This template is used only in mobile view ports!
 */

?>

<?php if (!empty($entries)): ?>
    <li class="d-md-none"><hr class="dropdown-divider"></li>
    <?php foreach ($entries as $entry): ?>
        <?php if ($entry instanceof MenuLink): ?>
            <li class="d-md-none footer-nav-entry">
                <?= Html::a($entry->getIcon() . ' ' . ($entry->getLink()->encodeLabel ? Html::encode($entry->getLabel()) : $entry->getLabel()), $entry->getUrl(), $entry->getHtmlOptions()); ?>
            </li>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
