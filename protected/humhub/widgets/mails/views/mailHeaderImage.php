<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\helpers\ScssHelper;
use humhub\helpers\MailStyleHelper;
use yii\helpers\Url;

/**
 * @var View $this
 * @var string|null $imgUrl
 * @var string $appName
 * @var int $verticalMargin
 * @var ?string $backgroundColor
 */

$contrastColor = $backgroundColor
    ? ScssHelper::getColorContrast($backgroundColor)
    : MailStyleHelper::getTextColorContrast();
?>

<a href="<?= Url::to(['/'], true) ?>"
   style="text-decoration: none; font-size: 18px; font-family: <?= MailStyleHelper::getFontFamily() ?>; color: <?= $contrastColor ?>; font-weight: 700;">
    <?php if ($imgUrl) : ?>
        <?= Html::img($imgUrl, ['alt' => $appName, 'style' => 'margin:' . $verticalMargin . 'px auto;']) ?>
    <?php else: ?>
        <span style="display: inline-block; line-height: 27px; text-align: left; margin: <?= $verticalMargin ?>px 0;">
            <?= Html::encode($appName) ?>
        </span>
    <?php endif; ?>
</a>
