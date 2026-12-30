<?php

use humhub\components\View;
use humhub\components\VueExtensions;
use humhub\helpers\Html;
use humhub\modules\comment\assets\CommentVueAsset;
use humhub\modules\comment\Module;
use humhub\modules\comment\widgets\CommentLink;
use humhub\widgets\bootstrap\Link;
use humhub\widgets\Icon;

/** @var View $this */
/** @var \humhub\modules\content\models\Content $content */
/** @var string $id unique object id */
/** @var int $commentCount */
/** @var string $mode */
/** @var Module $module */

// The counter is part of the translated label. Both texts are on the element, `comment.js` only picks one
// when the number changes.
$labelText = Html::tag('span', Html::encode(CommentLink::getLabel($commentCount)), [
    'class' => 'comment-label',
    'data-label' => CommentLink::getLabelTemplate(),
    'data-label-zero' => CommentLink::getLabelWithoutCount(),
    'data-count' => $commentCount,
]);

$label = Icon::get('message-circle')->asString() . $labelText;

?>
<?php if ($mode == CommentLink::MODE_POPUP): ?>
    <?php // The popup's island (see `comment.showComments`) mounts on this page, not in a response ?>
    <?php CommentVueAsset::register($this) ?>
    <?php VueExtensions::register($this, VueExtensions::COMMENT) ?>
    <?php // The same text as the other variants (without the counter when there are no comments); not updated by the script ?>
    <?= Html::a(
        Icon::get('message-circle')->asString() . Html::encode(CommentLink::getLabel($commentCount)),
        '#',
        [
            'data-action-click' => 'comment.showComments',
            'data-content-id' => $content->id,
            'data-modal-title' => Yii::t('CommentModule.base', 'Comments'),
        ],
    ) ?>
<?php elseif (Yii::$app->user->isGuest): ?>
    <?= Html::a(
        $label,
        Yii::$app->user->loginUrl,
        ['data-bs-target' => '#globalModal']
    ) ?>
<?php else : ?>
    <?= Link::to($label)
        ->encodeLabel(false)
        ->action('comment.toggleComment', null, '#comment_' . $id) ?>
<?php endif; ?>
