<?php

use humhub\modules\comment\Events;
use humhub\modules\comment\Module;
use humhub\modules\user\models\User;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\models\Content;
use humhub\commands\IntegrityController;
use humhub\modules\content\widgets\WallEntryAddons;
use humhub\modules\content\widgets\WallEntryLinks;
use humhub\modules\file\models\File;

/** @noinspection MissedFieldInspection */
return [
    'id' => 'comment',
    'class' => Module::class,
    'isCoreModule' => true,
    // HTTP API (see docs/develop/concept-api.md). Routes point at
    // `controllers/api/CommentController`; Yii resolves the `api/` subdirectory from the
    // route itself. Registered prepended by the ModuleManager, so they win over the
    // generic fallback routing.
    'urlManagerRules' => [
        ['pattern' => 'api/v2/content/<id:\d+>/comments', 'route' => 'comment/api/comment/content-comments', 'verb' => ['GET', 'HEAD']],
        ['pattern' => 'api/v2/comment/<id:\d+>/replies', 'route' => 'comment/api/comment/replies', 'verb' => ['GET', 'HEAD']],
        ['pattern' => 'api/v2/comment', 'route' => 'comment/api/comment/create', 'verb' => 'POST'],
        ['pattern' => 'api/v2/comment/<id:\d+>', 'route' => 'comment/api/comment/view', 'verb' => ['GET', 'HEAD']],
        ['pattern' => 'api/v2/comment/<id:\d+>/permissions', 'route' => 'comment/api/comment/permissions', 'verb' => ['GET', 'HEAD']],
        ['pattern' => 'api/v2/comment/<id:\d+>', 'route' => 'comment/api/comment/update', 'verb' => 'PATCH'],
        ['pattern' => 'api/v2/comment/<id:\d+>', 'route' => 'comment/api/comment/delete', 'verb' => 'DELETE'],
    ],
    'events' => [
        [User::class, User::EVENT_BEFORE_DELETE, [Events::class, 'onUserDelete']],
        [ContentActiveRecord::class, ContentActiveRecord::EVENT_BEFORE_DELETE, [Events::class, 'onContentDelete']],
        [Content::class, Content::EVENT_BEFORE_HARD_DELETE, [Events::class, 'onContentHardDelete']],
        [IntegrityController::class, IntegrityController::EVENT_ON_RUN, [Events::class, 'onIntegrityCheck']],
        [WallEntryLinks::class, WallEntryLinks::EVENT_INIT, [Events::class, 'onWallEntryLinksInit']],
        [WallEntryAddons::class, WallEntryAddons::EVENT_INIT, [Events::class, 'onWallEntryAddonInit']],
        // A file of a comment that is deleted or changed on its own: the cached payloads of the comment list it
        [File::class, File::EVENT_AFTER_DELETE, [Events::class, 'onFileChanged']],
        [File::class, File::EVENT_AFTER_UPDATE, [Events::class, 'onFileChanged']],
    ],
];
