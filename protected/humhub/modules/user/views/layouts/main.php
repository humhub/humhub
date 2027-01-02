<?php

use humhub\assets\AppAsset;
use humhub\components\View;
use humhub\helpers\Html;
use humhub\widgets\FooterMenu;

/** @var View $this */
/** @var string $content */

AppAsset::register($this);

if (Yii::$app->img->loginBackground->exists()) {
    $this->registerCss(
        '.login-container { background-image: url("' . Yii::$app->img->loginBackground->getUrl() . '"); }',
    );
}

?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="<?= Yii::$app->img->loginBackground->exists() ? 'login-layout-background' : '' ?>">
<head>
    <title><?= Html::encode($this->pageTitle) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php $this->head() ?>
    <?= $this->render('@humhub/views/layouts/head'); ?>
    <meta charset="<?= Yii::$app->charset ?>">
</head>

<body class="login-container">
<?php $this->beginBody() ?>
<main id="main-content">
    <?= $content; ?>
</main>
<br/>
<footer>
    <?= FooterMenu::widget(['location' => FooterMenu::LOCATION_LOGIN]); ?>
</footer>
<?php $this->endBody() ?>
</body>

</html>
<?php $this->endPage() ?>
