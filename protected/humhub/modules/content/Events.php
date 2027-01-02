<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content;

use humhub\commands\CronController;
use humhub\commands\IntegrityController;
use humhub\components\Event;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\components\ContentAddonActiveRecord;
use humhub\modules\content\models\Content;
use humhub\modules\content\services\ContentSearchService;
use humhub\modules\file\events\FileVariantEvent;
use humhub\modules\file\models\File;
use humhub\modules\user\events\UserEvent;
use Yii;
use yii\base\BaseObject;
use yii\helpers\Console;

/**
 * Events provides callbacks to handle events.
 *
 * @author luke
 */
class Events extends BaseObject
{
    /**
     * Callback when a user is soft deleted.
     */
    public static function onUserSoftDelete(UserEvent $event): void
    {
        // Prevent accidental removal of unrelated or global content
        if (!$event->user->contentcontainer_id) {
            return;
        }

        // Delete user profile content on soft delete
        foreach (Content::findAll(['contentcontainer_id' => $event->user->contentcontainer_id]) as $content) {
            $record = $content->getPolymorphicRelation();
            $record === null ? $content->hardDeleteInternal() : $record->hardDelete();
        }
    }

    /**
     * Callback when a user is completely deleted.
     *
     * @param \yii\base\Event $event
     */
    public static function onUserDelete($event): void
    {
        $user = $event->sender;
        foreach (Content::findAll(['created_by' => $user->id]) as $content) {
            $record = $content->getPolymorphicRelation();
            $record === null ? $content->hardDeleteInternal() : $record->hardDelete();
        }
    }

    /**
     * Callback when a space is completely deleted.
     *
     * @param \yii\base\Event $event
     */
    public static function onSpaceDelete($event): void
    {
        // Prevent accidental removal of unrelated or global content
        if (!$event->sender->contentContainerRecord->id) {
            return;
        }

        foreach (Content::findAll(['contentcontainer_id' => $event->sender->contentContainerRecord->id]) as $content) {
            $content->delete();
        }
    }

    /**
     * Callback to validate module database records.
     *
     * @param Event $event
     */
    public static function onIntegrityCheck($event): void
    {
        /** @var IntegrityController $integrityController */
        $integrityController = $event->sender;

        $integrityController->showTestHeadline('Content Objects (' . Content::find()->count() . ' entries)');
        foreach (Content::find()->each() as $content) {
            /** @var Content $content */
            if (
                !$content->getCreatedBy()->exists()
                && $integrityController->showFix('Deleting content id ' . $content->id . ' of type ' . $content->object_model . ' without valid user!')
            ) {
                $content->getPolymorphicRelation()?->hardDelete();
            }

            if (
                $content->getPolymorphicRelation() === null
                && $integrityController->showFix('Deleting content id ' . $content->id . ' of type ' . $content->object_model . ' without valid content object!')
            ) {
                $content->hardDeleteInternal();
            }
        }
    }

    /**
     * On init of the WallEntryAddonWidget, attach the wall entry links widget.
     *
     * @param Event $event
     */
    public static function onWallEntryAddonInit($event): void
    {
        $event->sender->addWidget(
            widgets\WallEntryLinks::class,
            [
                'object' => $event->sender->object,
            ],
            ['sortOrder' => 10],
        );
    }

    /**
     * After a Content was deleted
     *
     * @param \yii\base\Event $event
     */
    public static function onContentAfterDelete($event): void
    {
        /** @var Content $content */
        $content = $event->sender;

        (new ContentSearchService($content))->delete();
    }

    public static function onFileAfterNewStoredFile($event): void
    {
        /** @var File $file */
        $file = $event->sender;

        self::updateSearchOfFile($file);
    }

    /**
     * A variant of a file was stored or deleted (e.g. subtitles): the search index takes its text
     *
     * @since 1.20
     */
    public static function onFileVariantChange(FileVariantEvent $event): void
    {
        self::updateSearchOfFile($event->file);
    }

    /**
     * Updates the search index of the content a file is attached to, also through a comment
     */
    private static function updateSearchOfFile(File $file): void
    {
        $record = $file->getPolymorphicRelation();
        $content = $record instanceof ContentActiveRecord || $record instanceof ContentAddonActiveRecord ? $record->content : null;

        if ($content instanceof Content) {
            (new ContentSearchService($content))->update();
        }
    }

    /**
     * Callback on daily cron job run
     */
    public static function onCronDailyRun(): void
    {
        Yii::$app->queue->push(new jobs\PurgeDeletedContents());
    }

    /**
     * Callback on before run cron action
     */
    public static function onCronBeforeAction($event): void
    {
        if (self::canPublishScheduledContent()) {
            /** @var CronController $controller */
            $controller = $event->sender;
            $controller->stdout('Publish scheduled content... ');
            self::publishScheduledContent();
            $controller->stdout('done.' . PHP_EOL, Console::FG_GREEN);
        }
    }

    private static function canPublishScheduledContent(): bool
    {
        $lastPublishTime = self::getModule()->settings->get('lastPublishScheduledTS');
        return $lastPublishTime === null
            || time() >= $lastPublishTime + self::getModule()->publishScheduledInterval * 60;
    }

    private static function publishScheduledContent(): void
    {
        if (Yii::$app->queue->push(new jobs\PublishScheduledContents())) {
            self::getModule()->settings->set('lastPublishScheduledTS', time());
        }
    }

    private static function getModule(): Module
    {
        return Yii::$app->getModule('content');
    }
}
