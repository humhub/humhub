<?php

use humhub\commands\CronController;
use humhub\commands\IntegrityController;
use humhub\components\ActiveRecord;
use humhub\models\RecordMap;
use humhub\modules\content\Events;
use humhub\modules\content\models\Content;
use humhub\modules\content\Module;
use humhub\modules\content\widgets\WallEntryAddons;
use humhub\modules\file\libs\FileVariants;
use humhub\modules\file\models\File;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;

return [
    'id' => 'content',
    'class' => Module::class,
    'isCoreModule' => true,
    // HTTP API (see docs/develop/concept-api.md) — the content context menu as data, consumed
    // by the ContentControls island.
    'urlManagerRules' => [
        ['pattern' => 'api/v2/content/<id:\d+>/controls', 'route' => 'content/api/controls/index', 'verb' => ['GET', 'HEAD']],
    ],
    'events' => [
        ['class' => IntegrityController::class, 'event' => IntegrityController::EVENT_ON_RUN, 'callback' => [Events::class, 'onIntegrityCheck']],
        ['class' => WallEntryAddons::class, 'event' => WallEntryAddons::EVENT_INIT, 'callback' => [Events::class, 'onWallEntryAddonInit']],
        ['class' => User::class, 'event' => User::EVENT_BEFORE_DELETE, 'callback' => [Events::class, 'onUserDelete']],
        ['class' => User::class, 'event' => User::EVENT_BEFORE_SOFT_DELETE, 'callback' => [Events::class, 'onUserSoftDelete']],
        ['class' => Space::class, 'event' => User::EVENT_BEFORE_DELETE, 'callback' => [Events::class, 'onSpaceDelete']],
        ['class' => Content::class, 'event' => Content::EVENT_AFTER_DELETE, 'callback' => [Events::class, 'onContentAfterDelete']],
        ['class' => File::class, 'event' => File::EVENT_AFTER_NEW_STORED_FILE, 'callback' => [Events::class, 'onFileAfterNewStoredFile']],
        ['class' => FileVariants::class, 'event' => FileVariants::EVENT_AFTER_CHANGE, 'callback' => [Events::class, 'onFileVariantChange']],
        ['class' => CronController::class, 'event' => CronController::EVENT_ON_DAILY_RUN, 'callback' => [Events::class, 'onCronDailyRun']],
        ['class' => CronController::class, 'event' => CronController::EVENT_BEFORE_ACTION, 'callback' => [Events::class, 'onCronBeforeAction']],
        ['class' => ActiveRecord::class, 'event' => ActiveRecord::EVENT_BEFORE_DELETE, 'callback' => [RecordMap::class, 'onActiveRecordDelete']],
    ],
    'consoleControllerMap' => [
        'content-search' => '\humhub\modules\content\commands\SearchController',
    ],

];
