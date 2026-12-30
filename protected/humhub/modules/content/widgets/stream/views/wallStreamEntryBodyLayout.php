<?php

use humhub\components\View;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\topic\models\Topic;
use humhub\modules\topic\widgets\TopicBadge;

/** @var View $this */
/** @var ContentActiveRecord $model */
/** @var string $header */
/** @var string $content */
/** @var string $footer */
/** @var Topic[] $topics */

?>

<div class="card content-card wall_<?= $model->getUniqueId() ?>">
    <div class="card-body">
        <div class="d-flex wall-entry-header">
            <?= $header ?>
        </div>

        <div class="wall-entry-body">
            <?php if ($topics !== []) : ?>
                <div class="topic-label-list d-flex gap-1 flex-wrap">
                    <?php foreach ($topics as $topic) : ?>
                        <?= TopicBadge::forTopic($topic, $model->content) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="wall-entry-content content" id="wall_content_<?= $model->getUniqueId() ?>">
                <?= $content ?>
            </div>

            <div class="wall-entry-footer">
                <?= $footer ?>
            </div>
        </div>
    </div>
</div>
