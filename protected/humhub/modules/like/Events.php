<?php

namespace humhub\modules\like;

use humhub\components\Event;
use humhub\models\RecordMap;
use humhub\modules\content\events\ContentEvent;
use humhub\modules\like\models\Like;
use Throwable;
use Yii;
use yii\base\BaseObject;
use yii\db\StaleObjectException;

class Events extends BaseObject
{
    /**
     * On User delete, also delete all comments
     *
     * @param Event $event
     * @return bool
     * @throws Throwable
     * @throws StaleObjectException
     */
    public static function onUserDelete($event)
    {
        foreach (Like::findAll(['created_by' => $event->sender->id]) as $like) {
            /** @var Like $like */
            $like->delete();
        }

        return true;
    }

    public static function onRecordMapDelete($event)
    {
        /** @var RecordMap $recordMap */
        $recordMap = $event->sender;

        // A like cannot be liked, but likes of likes may have been stored before. Collect them
        // and delete the deepest first, so a long chain doesn't recurse once per like.
        $likes = [];
        $recordMapIds = [$recordMap->id];
        while ($recordMapIds !== []) {
            $levelLikes = Like::findAll(['content_addon_record_id' => $recordMapIds]);
            if ($levelLikes === []) {
                break;
            }

            array_push($likes, ...$levelLikes);
            $recordMapIds = RecordMap::find()
                ->select('id')
                ->where(['model' => Like::class, 'pk' => array_map(fn(Like $like) => $like->id, $levelLikes)])
                ->column();
        }

        foreach (array_reverse($likes) as $like) {
            $like->delete();
        }

        return true;
    }

    /**
     * On hard delete of a content, delete all its likes
     *
     * @param Event $event
     * @return bool
     * @throws Throwable
     * @throws StaleObjectException
     */
    public static function onContentDelete($event)
    {
        foreach (Like::findAll(['content_id' => $event->sender->content->id]) as $like) {
            $like->delete();
        }

        return true;
    }

    /**
     * On hard delete of a Content record without a polymorphic content object
     * (e.g. cleaned up by the IntegrityController), delete all its likes too.
     */
    public static function onContentHardDelete(ContentEvent $event): void
    {
        foreach (Like::findAll(['content_id' => $event->content->id]) as $like) {
            $like->delete();
        }
    }

    /**
     * Callback to validate module database records.
     *
     * @param Event $event
     */
    public static function onIntegrityCheck($event): void
    {
        $integrityController = $event->sender;
        $integrityController->showTestHeadline('Like (' . Like::find()->count() . ' entries)');

        /** @var Like $like */
        foreach (Like::find()->each() as $like) {
            // Check underlying record exists
            if (
                !$like->getContent()->exists()
                && $integrityController->showFix('Deleting like id ' . $like->id . ' without existing target!')
            ) {
                $like->delete();
                continue;
            }

            // Check User exists
            if (
                !$like->getCreatedBy()->exists()
                && $integrityController->showFix('Deleting like id ' . $like->id . ' without existing user!')
            ) {
                $like->delete();
            }
        }
    }

    /**
     * On initalizing the wall entry controls also add the like link widget
     *
     * @param Event $event
     */
    public static function onWallEntryLinksInit($event): void
    {
        $event->sender->addWidget(widgets\LikeLink::class, ['object' => $event->sender->object], ['sortOrder' => 20]);
    }

    /**
     * @return Module the like module
     */
    private static function getModule()
    {
        return Yii::$app->getModule('like');
    }

}
