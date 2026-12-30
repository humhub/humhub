<?php

use humhub\helpers\Html;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\content\widgets\stream\WallStreamEntryOptions;
use humhub\modules\post\models\Post;

/** @var Post $post */
/** @var WallStreamEntryOptions $renderOptions */
/** @var bool $enableDynamicFontSize */
/** @var int $collapsedPostHeight */
/** @var bool $guestExpandPosts */

$isDetailView = $renderOptions->isViewContext(WallStreamEntryOptions::VIEW_CONTEXT_DETAIL) || $guestExpandPosts;

?>
<div data-ui-widget="post.Post" <?php if (!$isDetailView): ?>data-state="collapsed"<?php endif; ?>
     data-dynamic-font-size="<?= intval($enableDynamicFontSize) ?>" data-ui-init id="post-content-<?= $post->id ?>">
    <?php if (!empty($post->title)): ?>
        <h1 class="post-title"><?= Html::encode($post->title) ?></h1>
    <?php endif; ?>
    <div
        data-ui-markdown
        <?php if (!$isDetailView): ?>
            data-ui-show-more
        <?php endif; ?>
        <?php if ($collapsedPostHeight > 0): ?>
            data-collapse-at="<?= $collapsedPostHeight ?>"
        <?php endif; ?>
    >
        <?= RichText::output($post->message, ['record' => $post, 'contextId' => 'post']) ?>
    </div>
</div>
