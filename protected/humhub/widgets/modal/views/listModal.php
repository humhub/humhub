<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\helpers\Html;
use humhub\widgets\Icon;
use humhub\widgets\modal\Modal;
use humhub\widgets\modal\ModalButton;
use yii\helpers\Url;

/**
 * The view of `humhub\widgets\modal\ListModal`: rows in core's list style (`.hh-list`)
 *
 * @since 1.20
 * @var string $title the dialog's title, HTML (a translated string, its parameters encoded)
 * @var array[] $entries each `label`, and optionally `url`, `image` (HTML), `icon` (an icon
 * name, when there is no image), `meta` (plain text), `badge` (plain text), `value` (plain text,
 * right-aligned, e.g. "2 × 19.00 €")
 * @var array|null $more when the entries are not all: `label` and `url` of the page listing all
 * @var int $moreCount when the entries are not all and there is no such page: how many are left out
 */
?>
<?php Modal::beginDialog([
    'title' => $title,
    'scrollable' => true,
    'footer' => ModalButton::cancel(Yii::t('base', 'Close')),
]) ?>
    <div class="hh-list list-modal">
        <ul role="list">
            <?php foreach ($entries as $entry) : ?>
                <li>
                    <?php $linked = !empty($entry['url']); ?>
                    <?= $linked
                        ? Html::beginTag('a', ['href' => Url::to($entry['url']), 'class' => 'list-modal-entry', 'data-modal-close' => 1])
                        : Html::beginTag('div', ['class' => 'list-modal-entry']) ?>
                        <?php if (!empty($entry['image'])) : ?>
                            <span class="list-modal-image" aria-hidden="true"><?= $entry['image'] ?></span>
                        <?php else : ?>
                            <span class="list-modal-icon" aria-hidden="true"><?= Icon::get($entry['icon'] ?? 'circle') ?></span>
                        <?php endif; ?>
                        <span class="list-modal-text">
                            <span class="list-modal-name"><?= Html::encode($entry['label']) ?></span>
                            <?php if (($entry['meta'] ?? '') !== '') : ?>
                                <span class="list-modal-sub"><?= Html::encode($entry['meta']) ?></span>
                            <?php endif; ?>
                        </span>
                        <?php if (!empty($entry['badge'])) : ?>
                            <span class="badge badge-accent"><?= Html::encode($entry['badge']) ?></span>
                        <?php endif; ?>
                        <?php if (($entry['value'] ?? '') !== '') : ?>
                            <span class="list-modal-value"><?= Html::encode($entry['value']) ?></span>
                        <?php endif; ?>
                    <?= Html::endTag($linked ? 'a' : 'div') ?>
                </li>
            <?php endforeach; ?>
            <?php if ($moreCount > 0) : ?>
                <li><div class="list-modal-entry list-modal-more"><?= Html::encode(Yii::t('base', 'and {count} more', ['count' => $moreCount])) ?></div></li>
            <?php endif; ?>
            <?php if (!empty($more)) : ?>
                <li><?= Html::a(Html::encode($more['label']), Url::to($more['url']), ['class' => 'list-modal-entry list-modal-more', 'data-modal-close' => 1]) ?></li>
            <?php endif; ?>
        </ul>
    </div>
<?php Modal::endDialog() ?>
