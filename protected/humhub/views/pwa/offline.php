<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\components\View;
use humhub\helpers\Html;
use humhub\helpers\ScssHelper;

/** @var View $this */
?>
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Yii::t('base', 'Unable to connect to {site}', ['{site}' => Html::encode(Yii::$app->name)]); ?></title>
    <style type="text/css">
        body {
            background: <?= $this->theme->variable('primary') ?>;
            color: <?= ScssHelper::getColorContrast('primary') ?? '#fff' ?>;
            font-family: "HelveticaNeue-Light", "Helvetica Neue Light", "Helvetica Neue", Helvetica, Arial, "Lucida Grande", sans-serif;
            font-weight: 300;
        }

        body a {
            color: <?= ScssHelper::getColorContrast('primary') ?? '#fff' ?>;
        }

        #content {
            text-align: center;
            margin-top: 15%;
        }

        #content p {
            line-height: 30px;
        }

        #content .smilie {
            font-size: 60px;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
<div id="content">
    <span class="smilie">:-(</span>
    <h1><?= Yii::t('base', 'Hm...'); ?></h1>
    <h2><?= Yii::t('base', 'Unable to connect to {site}', ['{site}' => Html::encode(Yii::$app->name)]); ?></h2>
    <p><?= Yii::t('base', 'Please check your internet connection and <a href="?">refresh</a> this page once you are online again!'); ?></p>
</div>
</body>
</html>
