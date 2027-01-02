<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file;

use humhub\components\ActiveRecord;
use humhub\components\behaviors\PolymorphicRelation;
use humhub\modules\file\handler\FileHandlerCollection;
use humhub\modules\file\handler\SubtitlesFileHandler;
use humhub\modules\file\libs\ImageHelper;
use humhub\modules\file\libs\MediaHelper;
use humhub\modules\file\models\File;
use Yii;
use yii\base\BaseObject;
use yii\base\Event;
use yii\helpers\Console;

/**
 * Events provides callbacks to handle events.
 *
 * @author luke
 */
class Events extends BaseObject
{
    /**
     * On init of the WallEntryAddonWidget, attach the files of the content.
     *
     * @param Event $event
     */
    public static function onWallEntryAddonInit($event): void
    {
        $event->sender->addWidget(widgets\ShowFiles::class, ['object' => $event->sender->object], ['sortOrder' => 5]);
    }

    /**
     * On cron daily run do some cleanup stuff.
     * We delete all files which are not assigned to object_model/object_id
     * within 1 day.
     *
     * @param Event $event
     */
    public static function onCronDailyRun($event): void
    {

        $controller = $event->sender;
        $controller->stdout('Deleting old unassigned files... ');

        // Delete unused files
        $deleteTime = time() - (60 * 60 * 24); // Older than 1 day
        foreach (File::find()->andWhere(['<', 'created_at', date('Y-m-d', $deleteTime)])->andWhere('(object_model IS NULL or object_model = "")')->andWhere(['standalone' => 0])->all() as $file) {
            $file->delete();
        }

        $controller->stdout('done.' . PHP_EOL, Console::FG_GREEN);
    }

    /**
     * Callback to validate module database records.
     *
     * @param Event $event
     */
    public static function onIntegrityCheck($event): void
    {
        $integrityController = $event->sender;
        $integrityController->showTestHeadline('File Module (' . File::find()->count() . ' entries)');

        foreach (File::find()->each() as $file) {
            if ($file->object_model != '' && $file->object_id != '' && $file->getPolymorphicRelation() === null) {
                if ($integrityController->showFix('Deleting file id ' . $file->id . ' without existing target!')) {
                    $file->delete();
                }
            }
        }
    }

    /**
     * On delete of a model, check there are files bound to it and delete them
     *
     * @param Event $event
     */
    public static function onBeforeActiveRecordDelete($event): void
    {
        /** @var ActiveRecord $record */
        $record = $event->sender;
        $pk = $record->getPrimaryKey();

        // Check if primary key exists and is not array (multiple pk)
        if ($pk !== null && !is_array($pk)) {
            foreach (File::find()->where(['object_id' => $pk, 'object_model' => PolymorphicRelation::getObjectModel($record)])->all() as $file) {
                $file->delete();
            }
        }
    }

    public static function onUserDelete($event)
    {
        foreach (File::findAll(['created_by' => $event->sender->id]) as $file) {
            $file->delete();
        }
        return true;
    }

    /**
     * Collects the metadata of a file that got new content: the dimensions of an image,
     * the size and duration of a video, the duration of an audio file
     *
     * @since 1.20
     */
    public static function onAfterNewStoredFile(Event $event): void
    {
        ImageHelper::collectDimensions($event->sender);
        MediaHelper::collectMediaInfo($event->sender);
    }

    /**
     * Registers the file module's own handlers (the subtitles editor of audio and video files)
     *
     * @since 1.20
     */
    public static function onFileHandlerCollectionInit(Event $event): void
    {
        /** @var FileHandlerCollection $collection */
        $collection = $event->sender;
        $file = $collection->file;

        if ($collection->type !== FileHandlerCollection::TYPE_EDIT
            || !$file instanceof File
            || Yii::$app->user->isGuest
            || !str_starts_with((string)$file->mime_type, 'video/') && !str_starts_with((string)$file->mime_type, 'audio/')
            || !$file->canDelete()) {
            return;
        }

        $collection->register(new SubtitlesFileHandler());
    }
}
