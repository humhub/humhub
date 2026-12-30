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
/** @var string $title the title as HTML */
/** @var string $titleTag */
/** @var array|null $titleAction */
/** @var string $menu */
/** @var string|null $collapseId */
/** @var string $content */
/** @var array $options */
/** @var array $bodyOptions */

$titleId = $id . '-title';
Html::addCssClass($options, ['card', 'content-card', 'sidebar-card']);
if ($title !== '') {
    $options['aria-labelledby'] = $titleId;
}

Html::addCssClass($bodyOptions, 'card-body');
if ($collapseId !== null) {
    // `ui.sidebarCard.SidebarCard` restores the remembered state; visible until then
    $options['data-ui-widget'] = 'ui.sidebarCard.SidebarCard';
    $options['data-ui-init'] = true;
    $bodyOptions['id'] = $collapseId;
    Html::addCssClass($bodyOptions, ['collapse', 'show']);
}

if ($titleAction !== null) {
    Html::addCssClass($titleAction, 'card-title-action');
    $title = Html::button($title, $titleAction);
}
?>
<?= Html::beginTag($title !== '' ? 'section' : 'div', $options) ?>
    <?php if ($title !== '' || $menu !== '') : ?>
        <div class="card-header">
            <?php if ($title !== '') : ?>
                <?= Html::tag($titleTag, $title, ['id' => $titleId, 'class' => 'card-title']) ?>
            <?php endif; ?>
            <?php if ($menu !== '') : ?>
                <div class="card-header-actions"><?= $menu ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?= Html::tag('div', $content, $bodyOptions) ?>
<?= Html::endTag($title !== '' ? 'section' : 'div') ?>
