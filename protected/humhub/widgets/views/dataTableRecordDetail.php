<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\helpers\Html;
use humhub\widgets\Icon;
use humhub\widgets\modal\ModalButton;

/**
 * The view of `humhub\widgets\DataTableRecordDetail`
 *
 * @since 1.20
 * @var array[] $facts
 * @var array[] $lists each also `showAll` (whether "Show all" opens the dialog) and `moreCount`
 * (the items neither shown nor reachable by "Show all")
 * @var bool $manyLists more lists than stand beside the facts
 * @var string|array|null $recordUrl
 * @var string $recordLabel
 * @var string $id
 */
?>
<div class="data-table-record-detail">
    <?php // Many lists: facts and lists in one grid?>
    <div class="data-table-record-detail-body<?= $manyLists ? ' has-many-lists' : '' ?>">
        <?php if ($facts !== []) : ?>
            <dl class="data-table-record-facts">
                <?php foreach ($facts as $fact) : ?>
                    <div<?= empty($fact['wide']) ? '' : ' class="is-wide"' ?>>
                        <dt><?= Html::encode($fact['label']) ?></dt>
                        <dd><?php
                            // A text: one line (a `wide` one: three), cut off with an ellipsis, the full text in the
                            // tooltip; HTML (a badge, a link) as it is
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

        <?php if ($lists !== []) : ?>
            <div class="data-table-record-lists">
                <?php foreach ($lists as $i => $list) : ?>
                    <?php $titleId = $id . '-list-' . $i; ?>
                    <?php $help = $list['help'] ?? ''; ?>
                    <section class="data-table-record-list<?= empty($list['wide']) ? '' : ' is-wide' ?>" aria-labelledby="<?= $titleId ?>">
                        <?php if ($help === '') : ?>
                            <h4 id="<?= $titleId ?>"><?= Html::encode($list['title']) ?></h4>
                        <?php else : ?>
                            <div class="data-table-record-list-title">
                                <h4 id="<?= $titleId ?>"><?= Html::encode($list['title']) ?></h4>
                                <?= Icon::get('info-circle')->tooltip($help)->focusable() ?>
                            </div>
                        <?php endif; ?>
                        <?php if (empty($list['items'])) : ?>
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
                        <?php endif; ?>
                        <?php $showAll = $list['showAll'] && !empty($list['items']); ?>
                        <?php if ($showAll || !empty($list['button'])) : ?>
                            <div class="data-table-record-list-buttons">
                                <?php if ($showAll) : ?>
                                    <?= ModalButton::light(Yii::t('base', 'Show all {count}', ['count' => $list['total']]))
                                    ->sm()
                                    ->load($list['showAllUrl'])
                                    ->options(['aria-label' => Yii::t('base', 'Show all {count}: {title}', ['count' => $list['total'], 'title' => $list['title']])]) ?>
                                <?php endif; ?>
                                <?php if (!empty($list['button'])) : ?>
                                    <?= ModalButton::light($list['button']['label'])
                                    ->icon($list['button']['icon'] ?? null)
                                    ->sm()
                                    ->load($list['button']['url']) ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($recordUrl !== null && $recordLabel !== '') : ?>
        <p class="data-table-record-link"><?= Html::a(Html::encode($recordLabel), $recordUrl) ?></p>
    <?php endif; ?>
</div>
