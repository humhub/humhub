<?php

namespace humhub\modules\comment;

use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\events\ContentEvent;
use humhub\modules\content\widgets\WallEntryAddons;
use humhub\modules\comment\models\Comment;
use humhub\modules\comment\services\CommentPayloadCache;
use humhub\modules\file\models\File;
use Yii;
use yii\base\Component;
use yii\base\Event;

class Events extends Component
{
    public static function onContentDelete(Event $event): void
    {
        /** @var ContentActiveRecord $sender */
        $sender = $event->sender;

        foreach (Comment::find()->where(['content_id' => $sender->content->id])->all() as $comment) {
            $comment->delete();
        }
    }

    /**
     * On hard delete of a Content record without a polymorphic content object
     * (e.g. cleaned up by the IntegrityController), delete all its comments too.
     */
    public static function onContentHardDelete(ContentEvent $event): void
    {
        foreach (Comment::findAll(['content_id' => $event->content->id]) as $comment) {
            $comment->delete();
        }
    }

    public static function onUserDelete(Event $event)
    {
        foreach (Comment::findAll(['created_by' => $event->sender->id]) as $comment) {
            $comment->delete();
        }

        return true;
    }

    public static function onIntegrityCheck(Event $event): void
    {
        $integrityController = $event->sender;
        $integrityController->showTestHeadline('Comment Module (' . Comment::find()->count() . ' entries)');

        // Loop over all comments
        /** @var Comment $c */
        foreach (Comment::find()->each() as $c) {

            // Check underlying record exists
            if (
                !$c->getContent()->exists()
                && $integrityController->showFix('Deleting comment id ' . $c->id . ' without existing target!')
            ) {
                $c->delete();
                continue;
            }

            // User exists
            if (
                !$c->getCreatedBy()->exists()
                && $integrityController->showFix('Deleting comment id ' . $c->id . ' without existing user!')
            ) {
                $c->delete();
            }
        }
    }

    /**
     * On init of the WallEntryLinksWidget, attach the comment link widget.
     *
     * @param Event $event
     */
    public static function onWallEntryLinksInit($event): void
    {
        if ($event->sender->object->content === null) {
            return;
        }

        $content = $event->sender->object->content;

        /** @var Module $module */
        $module = Yii::$app->getModule('comment');

        if ((Yii::$app->user->isGuest && $module->guestHideComments) || $module->canComment($content)) {
            $event->sender->addWidget(widgets\CommentLink::class, ['content' => $content], ['sortOrder' => 10]);
        }
    }

    /**
     * On init of the WallEntryAddonWidget, attach the comment widget.
     *
     * @param Event $event
     */
    public static function onWallEntryAddonInit($event): void
    {
        /** @var WallEntryAddons $wallEntryAddons */
        $wallEntryAddons = $event->sender;

        $wallEntryAddons->addWidget(widgets\Comments::class, [
            'content' => $wallEntryAddons->object->content,
            'renderOptions' => $wallEntryAddons->renderOptions,
        ], ['sortOrder' => 30]);
    }

    /**
     * A file was deleted or changed (`File::EVENT_AFTER_DELETE`, `File::EVENT_AFTER_UPDATE`): when it is attached to a
     * comment, the cached payloads of the comment's content are retired
     * ({@see CommentPayloadCache::invalidateContent()}).
     *
     * The payload of a comment lists its attached files, each with its description (`altText`). The cache otherwise
     * only learns of a change when the comment itself is saved or deleted, but a file changes without that: the edit
     * form deletes a file the user removes at once (`DELETE /api/v2/file/<id>`) and stores the description of an
     * image through `PATCH /api/v2/file/<id>` ({@see File::setAltText()}, which triggers the update event), and a
     * module may delete or save a file of a comment as well. Without this handler every reader would keep getting
     * the deleted file, or the old description, for up to the TTL of the cache.
     *
     * A file of another record, or of none, changes nothing here.
     *
     * @param Event $event
     * @since 1.20
     */
    public static function onFileChanged($event): void
    {
        /** @var File $file */
        $file = $event->sender;

        if ($file->object_model !== Comment::class || empty($file->object_id)) {
            return;
        }

        // The file knows its content since it was attached; a comment that is gone has retired its payloads itself
        $contentId = $file->content_id
            ?: Comment::find()->select('content_id')->where(['id' => $file->object_id])->scalar();

        if ($contentId) {
            CommentPayloadCache::invalidateContent((int)$contentId);
        }
    }

}
