<?php

use humhub\assets\TopNavigationAsset;
use humhub\helpers\Html;
use humhub\widgets\Icon;

/** @var \humhub\components\View $this */
/** @var \humhub\widgets\TopMenu $menu */
/** @var \humhub\widgets\menu\MenuLink[] $entries */

TopNavigationAsset::register($this);

?>

<?php foreach ($entries as $entry) : ?>
    <li class="nav-item top-menu-item">
        <?php
        $options = $entry->getHtmlOptions();
        $class = $options['class'] ?? '';
        $class = is_array($class) ? implode(' ', $class) : $class;
        $options['class'] = trim('nav-link ' . ($entry->getIsActive() ? 'active ' : '') . $class);
        ?>
        <?= Html::a(
            $entry->getIcon() . '<br />' . ($entry->getLink()->encodeLabel ? Html::encode($entry->getLabel()) : $entry->getLabel()),
            $entry->getUrl(),
            $options,
        ) ?>
    </li>
<?php endforeach; ?>

<li id="top-menu-sub" class="nav-item dropdown" style="display:none;">
    <a href="#" id="top-dropdown-menu" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
        <?= Icon::get('align-justified') ?><br>
        <?= Yii::t('base', 'Menu'); ?>
    </a>
    <ul id="top-menu-sub-dropdown" class="dropdown-menu dropdown-menu-end">

    </ul>
</li>
