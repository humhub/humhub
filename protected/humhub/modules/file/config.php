<?php

use humhub\modules\file\Module;
use humhub\modules\content\widgets\WallEntryAddons;
use humhub\commands\CronController;
use humhub\commands\IntegrityController;
use humhub\modules\file\Events;
use humhub\modules\file\handler\FileHandlerCollection;
use humhub\modules\file\models\File;
use humhub\modules\user\models\User;
use humhub\components\ActiveRecord;

return [
    'id' => 'file',
    'class' => Module::class,
    'isCoreModule' => true,
    'consoleControllerMap' => [
        'file' => 'humhub\modules\file\commands\FileController',
    ],
    // HTTP API (see docs/develop/concept-api.md) — the endpoint the Vue upload field posts to.
    'urlManagerRules' => [
        ['pattern' => 'api/v2/file', 'route' => 'file/api/file/create', 'verb' => 'POST'],
        // The files of a record: `?objectModel=<class>&objectId=<id>`
        ['pattern' => 'api/v2/file', 'route' => 'file/api/file/index', 'verb' => ['GET', 'HEAD']],
        ['pattern' => 'api/v2/file/<id:\d+>', 'route' => 'file/api/file/delete', 'verb' => 'DELETE'],
        ['pattern' => 'api/v2/file/<id:\d+>', 'route' => 'file/api/file/update', 'verb' => 'PATCH'],
        ['pattern' => 'api/v2/file/<id:\d+>/versions', 'route' => 'file/api/file/versions', 'verb' => ['GET', 'HEAD']],
        // By id, or by guid for a file of a rich text (`file-guid:`)
        ['pattern' => 'api/v2/file/<id:[\da-f-]+>/variants', 'route' => 'file/api/file/variants', 'verb' => ['GET', 'HEAD']],
        ['pattern' => 'api/v2/file/<id:[\da-f-]+>/handlers', 'route' => 'file/api/file/handlers', 'verb' => ['GET', 'HEAD']],
    ],
    'events' => [
        ['class' => WallEntryAddons::class, 'event' => WallEntryAddons::EVENT_INIT, 'callback' => [Events::class, 'onWallEntryAddonInit']],
        ['class' => CronController::class, 'event' => CronController::EVENT_ON_DAILY_RUN, 'callback' => [Events::class, 'onCronDailyRun']],
        ['class' => IntegrityController::class, 'event' => IntegrityController::EVENT_ON_RUN, 'callback' => [Events::class, 'onIntegrityCheck']],
        ['class' => ActiveRecord::class, 'event' => ActiveRecord::EVENT_BEFORE_DELETE, 'callback' => [Events::class, 'onBeforeActiveRecordDelete']],
        ['class' => User::class, 'event' => User::EVENT_BEFORE_DELETE, 'callback' => [Events::class, 'onUserDelete']],
        ['class' => File::class, 'event' => File::EVENT_AFTER_NEW_STORED_FILE, 'callback' => [Events::class, 'onAfterNewStoredFile']],
        ['class' => FileHandlerCollection::class, 'event' => FileHandlerCollection::EVENT_INIT, 'callback' => [Events::class, 'onFileHandlerCollectionInit']],
    ],
];
