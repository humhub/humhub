<?php

use humhub\helpers\Html;
use humhub\widgets\menu\MoreMenu;

/* @var $this \humhub\components\View */
/* @var $menu \humhub\widgets\TopMenu */
/* @var $entries \humhub\widgets\menu\MenuLink[] */

?>

<?php foreach ($entries as $entry) : ?>
    <li class="nav-item">
        <?php
        $options = $entry->getHtmlOptions();
        $class = $options['class'] ?? '';
        $class = is_array($class) ? implode(' ', $class) : $class;
        $options['class'] = trim('nav-link ' . ($entry->getIsActive() ? 'active ' : '') . $class);
        ?>
        <?= Html::a(
            $entry->getIcon() . ($entry->getLink()->encodeLabel ? Html::encode($entry->getLabel()) : $entry->getLabel()),
            $entry->getUrl(),
            $options,
        ) ?>
    </li>
<?php endforeach; ?>

<?php // The entries that don't fit, moved here by `humhub.ui.navOverflow`, the list being `#top-menu-nav.nav-overflow` of the layout ?>
<?= MoreMenu::widget(['showLabel' => true]) ?>
