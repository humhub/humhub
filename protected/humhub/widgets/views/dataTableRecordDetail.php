<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\helpers\Html;
use humhub\widgets\bootstrap\Badge;
use humhub\widgets\Icon;
use humhub\widgets\modal\ModalButton;

/**
 * The view of `humhub\widgets\DataTableRecordDetail`
 *
 * @since 1.20
 * @var array[] $sections each `title`, `help`, and `facts` (the facts with a value; `parts`: the sections inside it,
 * each `title` and `facts`) or `list` (a list, also
 * `showAll`: whether "Show all" opens the dialog, and `moreCount`: the items neither shown nor reachable by
 * "Show all")
 * @var string|array|null $recordUrl
 * @var string $recordLabel
 * @var string $id
 */
?>
<div class="data-table-record-detail">
    <div class="data-table-record-sections">
        <?php foreach ($sections as $i => $section) : ?>
            <?php $titleId = $id . '-section-' . $i; ?>
            <?php $list = $section['list'] ?? null; ?>
            <section class="data-table-record-section<?= $list === null ? '' : ' is-list' ?>" aria-labelledby="<?= $titleId ?>">
                <?php if (($section['help'] ?? '') === '') : ?>
                    <h4 id="<?= $titleId ?>"><?= Html::encode($section['title']) ?></h4>
                <?php else : ?>
                    <div class="data-table-record-section-title">
                        <h4 id="<?= $titleId ?>"><?= Html::encode($section['title']) ?></h4>
                        <?= Icon::get('info-circle')->tooltip($section['help'])->focusable() ?>
                    </div>
                <?php endif; ?>
                <?php if ($list === null) : ?>
                    <?php foreach (array_merge([['facts' => $section['facts']]], $section['parts'] ?? []) as $p => $part) : ?>
                    <?php if ($p > 0) : ?>
                        <h5><?= Html::encode($part['title']) ?></h5>
                    <?php endif; ?>
                    <?php
                    // A fact without a label: a text under the section's title alone (a Space's About), cut off after a
                    // few lines, the full text in the tooltip
                    $texts = array_filter($part['facts'], static fn(array $fact): bool => ($fact['label'] ?? '') === '');
                    $labelled = array_diff_key($part['facts'], $texts);
                    foreach (array_filter($texts, static fn(array $fact): bool => trim((string)($fact['value'] ?? '')) !== '') as $fact) : ?>
                        <p class="data-table-record-value data-table-record-text" data-tooltip="overflow"><?= Html::encode($fact['value']) ?></p>
                    <?php endforeach; ?>
                    <?php if ($labelled) : ?>
                    <dl class="data-table-record-facts">
                        <?php foreach ($labelled as $fact) : ?>
                            <div<?= empty($fact['wide']) ? '' : ' class="is-wide"' ?>>
                                <dt><?= Html::encode($fact['label']) ?></dt>
                                <dd><?php
                                    // A text: one line (a `wide` one: three), cut off with an ellipsis, the full text in the
                                    // tooltip; HTML (a badge, a link) as it is
                                    $badge = $fact['badge'] ?? null;
                            if ($badge !== null) {
                                // A badge; one naming a filter of the table sets it (DataTable.vue onDetailsClick()), as in the table
                                $filterLabel = Yii::t('base', 'Filter by {value}', ['value' => $badge['text']]);
                                $fact['html'] = isset($badge['filter'], $badge['value'])
                                    ? Html::button(Html::encode($badge['text']), [
                                        'class' => array_filter(['badge', Badge::toneClass($badge['tone'] ?? null)]),
                                        'data-table-filter' => $badge['filter'],
                                        'data-table-filter-value' => $badge['value'],
                                        'data-bs-toggle' => 'tooltip',
                                        'data-bs-title' => $filterLabel,
                                        'aria-label' => $filterLabel,
                                    ])
                                    : Html::tag('span', Html::encode($badge['text']), ['class' => array_filter(['badge', Badge::toneClass($badge['tone'] ?? null)])]);
                            }
                            $isHtml = isset($fact['html']);
                            $value = $isHtml ? $fact['html'] : Html::encode($fact['value']);
                            $options = $isHtml
                                ? ['class' => 'data-table-record-value is-html']
                                : ['class' => 'data-table-record-value', 'data-tooltip' => 'overflow'];
                            echo empty($fact['url']) ? Html::tag('span', $value, $options) : Html::a($value, $fact['url'], $options);
                            ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                    <?php endif; ?>
                    <?php endforeach; ?>
                <?php elseif (empty($list['items'])) : ?>
                    <p><?= Html::encode($list['empty'] ?? Yii::t('base', 'None')) ?></p>
                <?php else : ?>
                    <ul>
                        <?php foreach ($list['items'] as $item) : ?>
                            <li>
                                <?= $item['image'] ?? '' ?>
                                <?php $options = ['class' => 'data-table-record-item-name', 'data-tooltip' => 'overflow']; ?>
                                <?= empty($item['url'])
                                ? Html::tag('span', Html::encode($item['label']), $options)
                                : Html::a(Html::encode($item['label']), $item['url'], $options) ?>
                                <?php if (!empty($item['badge'])) : ?>
                                    <span class="badge badge-accent"><?= Html::encode($item['badge']) ?></span>
                                <?php endif; ?>
                                <?php if (($item['value'] ?? '') !== '') : ?>
                                    <span class="data-table-record-item-value"><?= Html::encode($item['value']) ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($list['moreCount'] > 0) : ?>
                        <p class="data-table-record-list-more"><?= Html::encode(Yii::t('base', 'and {count} more', ['count' => $list['moreCount']])) ?></p>
                    <?php endif; ?>
                    <?php if ($list['showAll']) : ?>
                        <?= ModalButton::light(Yii::t('base', 'Show all {count}', ['count' => $list['total']]))
                        ->sm()
                        ->load($list['showAllUrl'])
                        ->options(['aria-label' => Yii::t('base', 'Show all {count}: {title}', ['count' => $list['total'], 'title' => $section['title']])]) ?>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>

    <?php if ($recordUrl !== null && $recordLabel !== '') : ?>
        <p class="data-table-record-link"><?= Html::a(Html::encode($recordLabel), $recordUrl) ?></p>
    <?php endif; ?>
</div>
