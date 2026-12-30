<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\components\View;
use humhub\helpers\Html;

/** @var View $this */
/** @var string $id */
/** @var string $title */
/** @var string $titleTag */
/** @var string $description */
/** @var string $badges */
/** @var string|array|null $backUrl */
/** @var string|null $backLabel */
/** @var string $buttons */
/** @var string $actions */
/** @var string $menu */
/** @var string $tabs */
/** @var string $content */
/** @var string $footer */
/** @var array $options */

$titleId = $id . '-title';
Html::addCssClass($options, ['card', 'content-card']);
if ($title !== '') {
    $options['aria-labelledby'] = $titleId;
}
?>
<?= Html::beginTag($title !== '' ? 'section' : 'div', $options) ?>
    <?php if ($title !== '' || $backUrl !== null || $buttons !== '' || $actions !== '' || $menu !== '') : ?>
        <div class="card-header">
            <?php if ($backUrl !== null) : ?>
                <?= $this->render('_backLink', ['url' => $backUrl, 'label' => $backLabel, 'class' => 'card-back']) ?>
            <?php endif; ?>
            <?php if ($title !== '') : ?>
                <div class="card-heading">
                    <?php if ($badges !== '') : ?>
                        <div class="card-title-line">
                            <?= Html::tag($titleTag, Html::encode($title), ['id' => $titleId, 'class' => 'card-title']) ?>
                            <?= $badges ?>
                        </div>
                    <?php else : ?>
                        <?= Html::tag($titleTag, Html::encode($title), ['id' => $titleId, 'class' => 'card-title']) ?>
                    <?php endif; ?>
                    <?php if ($description !== '') : ?>
                        <p class="card-subtitle"><?= $description ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($buttons !== '' || $actions !== '' || $menu !== '') : ?>
                <div class="card-header-actions">
                    <?= $buttons ?>
                    <?= $actions ?>
                    <?= $menu ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($tabs !== '') : ?>
        <div class="card-tabs"><?= $tabs ?></div>
    <?php endif; ?>
    <div class="card-body">
        <?= $content ?>
    </div>
    <?php if ($footer !== '') : ?>
        <div class="card-footer"><?= $footer ?></div>
    <?php endif; ?>
<?= Html::endTag($title !== '' ? 'section' : 'div') ?>
