<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\file;

use humhub\modules\comment\models\Comment;
use humhub\modules\content\models\Content;
use humhub\modules\file\actions\DownloadAction;
use humhub\modules\file\controllers\FileController;
use humhub\modules\file\Events;
use humhub\modules\file\models\File;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;
use yii\helpers\Console;

class FileAccessTest extends HumHubDbTestCase
{
    public function testUnassignedFileIsOnlyViewableByCreator()
    {
        $file = $this->createFile(['created_by' => 2]);

        $this->assertTrue($file->canView(User::findOne(2)));
        $this->assertFalse($file->canView(User::findOne(3)));
        $this->assertFalse($file->canView());
    }

    public function testPublicFileIsViewableByEveryone()
    {
        $file = $this->createFile(['created_by' => 2, 'public' => 1]);

        $this->assertTrue($file->canView(User::findOne(2)));
        $this->assertTrue($file->canView(User::findOne(3)));
        $this->assertTrue($file->canView());
    }

    public function testPublicFlagOverridesObjectPermissions()
    {
        self::becomeUser('Admin');

        $post = new Post(Space::findOne(5), Content::VISIBILITY_PRIVATE, ['message' => 'Private space post']);
        $this->assertTrue($post->save());

        $file = $this->createFile();
        $post->fileManager->attach($file);
        $file->refresh();

        self::logout();

        // User2 is no member of the private Space 5
        $this->assertFalse($file->canView(User::findOne(3)));

        $file->updateAttributes(['public' => 1]);
        $this->assertTrue($file->canView(User::findOne(3)));
    }

    public function testStandaloneFileCannotBeDeletedViaGenericApi()
    {
        $file = $this->createFile(['created_by' => 2, 'standalone' => 1, 'public' => 1]);

        $this->assertFalse($file->canDelete(User::findOne(2)));
        $this->assertFalse($file->canDelete(User::findOne(1)));
    }

    public function testFileOfCommentCanBeDeletedByCommentAuthorOnly()
    {
        // Post 3 was written by User1, the comment by User2
        self::becomeUser('User2');
        $comment = new Comment(['message' => 'With a file', 'content_id' => Post::findOne(['id' => 3])->content->id]);
        $this->assertTrue($comment->save());
        $file = $this->createFile(['created_by' => 3, 'object_model' => Comment::class, 'object_id' => $comment->id]);

        $this->assertTrue($file->canDelete());

        // Like the comment itself, see Comment::canDelete()
        self::becomeUser('Admin');
        $this->assertTrue($file->canDelete());

        // The author of the commented content
        self::becomeUser('User1');
        $this->assertFalse($file->canDelete());
    }

    public function testUnassignedFileCanBeDeleted()
    {
        $file = $this->createFile(['created_by' => 2]);

        $this->assertTrue($file->canDelete(User::findOne(2)));
    }

    public function testUnassignedFileCannotBeDeletedByNonCreator()
    {
        $file = $this->createFile(['created_by' => 2]);

        $this->assertFalse($file->canDelete(User::findOne(3)));
        $this->assertFalse($file->canDelete());
    }

    public function testUnassignedFileCannotBeAttachedByNonCreator()
    {
        self::becomeUser('Admin');
        $post = new Post(Space::findOne(5), Content::VISIBILITY_PRIVATE, ['message' => 'Attach IDOR test']);
        $this->assertTrue($post->save());
        self::logout();

        // File was created/uploaded by User 2, but a different user (User 3) tries to attach it
        self::becomeUser(User::findOne(3)->username);
        $file = $this->createFile(['created_by' => 2]);
        $post->fileManager->attach($file);
        self::logout();

        $file->refresh();
        $this->assertTrue(empty($file->object_model));
        $this->assertFalse($file->isAssigned());
    }

    public function testUnassignedFileCanBeAttachedByCreator()
    {
        self::becomeUser('Admin');
        $post = new Post(Space::findOne(5), Content::VISIBILITY_PRIVATE, ['message' => 'Attach by creator test']);
        $this->assertTrue($post->save());

        $file = $this->createFile();
        $post->fileManager->attach($file);
        self::logout();

        $file->refresh();
        $this->assertTrue($file->isAssigned());
        $this->assertEquals($post->id, $file->object_id);
    }

    public function testCronCleanupKeepsStandaloneFiles()
    {
        $standalone = $this->createFile(['standalone' => 1]);
        $unassigned = $this->createFile();

        $outdated = date('Y-m-d H:i:s', time() - 60 * 60 * 24 * 3);
        $standalone->updateAttributes(['created_at' => $outdated]);
        $unassigned->updateAttributes(['created_at' => $outdated]);

        Events::onCronDailyRun(new Event(['sender' => new class {
            public function stdout($string, ...$args)
            {
            }
        }]));

        $this->assertNotNull(File::findOne(['id' => $standalone->id]));
        $this->assertNull(File::findOne(['id' => $unassigned->id]));
    }

    public function testPrivateSpaceFileIsOnlyViewableWithSpaceAccess()
    {
        self::allowGuestAccess();
        $space = Space::findOne(5);
        $file = $this->createSpaceFile($space);

        // User1 is a member, User2 is not
        $this->assertTrue($file->canView(User::findOne(2)));
        $this->assertFalse($file->canView(User::findOne(3)));
        $this->assertFalse($file->canView(3));
        $this->assertFalse($file->canView());

        self::becomeUser('User2');
        $this->assertFalse($file->canView());
        self::logout();

        // An invitation does not grant access to private content
        $this->assertNotFalse($space->inviteMember(3, 1, false));
        $this->assertFalse($file->canView(User::findOne(3)));
    }

    public function testPrivateSpaceFileIsNotViewableByFormerMember()
    {
        $space = Space::findOne(5);
        $file = $this->createSpaceFile($space);

        self::becomeUser('Admin');
        $this->assertTrue($space->removeMember(2));
        self::logout();

        $this->assertFalse($file->canView(User::findOne(2)));
    }

    public function testPrivateSpaceFileAccessOfSystemAdminFollowsModuleSetting()
    {
        $space = Space::findOne(5);
        $file = $this->createSpaceFile($space);
        Membership::findOne(['space_id' => 5, 'user_id' => 1])->delete();

        $module = Yii::$app->getModule('space');
        $originalValue = $module->globalAdminCanAccessPrivateContent;

        try {
            $module->globalAdminCanAccessPrivateContent = false;
            $this->assertFalse($file->canView(User::findOne(1)));

            $module->globalAdminCanAccessPrivateContent = true;
            $this->assertTrue($file->canView(User::findOne(1)));
        } finally {
            $module->globalAdminCanAccessPrivateContent = $originalValue;
        }
    }

    public function testRegisteredOnlySpaceFileIsNotViewableByGuests()
    {
        self::allowGuestAccess();
        $file = $this->createSpaceFile(Space::findOne(1));

        // User3 (ID 4) is no member of Space 1
        $this->assertTrue($file->canView(User::findOne(4)));
        $this->assertFalse($file->canView());
    }

    public function testPublicSpaceFileFollowsGuestAccessSetting()
    {
        $file = $this->createSpaceFile(Space::findOne(2));

        $this->assertTrue($file->canView(User::findOne(3)));
        $this->assertFalse($file->canView());

        self::allowGuestAccess();
        $this->assertTrue($file->canView());
    }

    private function createSpaceFile(Space $space): File
    {
        $file = $this->createFile();
        $space->fileManager->attach($file, true);
        $file->refresh();
        $this->assertTrue($file->isAssignedTo($space));

        return $file;
    }

    public function testDownloadTokenOnlyResolvesEnabledUsers()
    {
        $file = $this->createFile(['created_by' => 2]);
        $user = User::findOne(2);
        $token = DownloadAction::generateDownloadToken($file, $user);

        $this->assertEquals($user->id, DownloadAction::getUserByDownloadToken($token, $file)?->id);

        foreach ([User::STATUS_DEACTIVATED, User::STATUS_NEED_APPROVAL, User::STATUS_SOFT_DELETED] as $status) {
            $user->updateAttributes(['status' => $status]);
            $this->assertNull(DownloadAction::getUserByDownloadToken($token, $file));
        }

        $user->updateAttributes(['status' => User::STATUS_ENABLED]);
        $this->assertEquals($user->id, DownloadAction::getUserByDownloadToken($token, $file)?->id);
    }

    public function testDownloadIsNotCacheableBySharedCaches()
    {
        self::becomeUser('User1');
        $file = $this->createFile();
        $file->store->setContent('Private content');
        Yii::$app->request->setQueryParams(['guid' => $file->guid]);

        $action = new DownloadAction('download', new FileController('file', Yii::$app->getModule('file')));
        $this->assertTrue($action->beforeRun());

        // The response depends on the access check of the current user
        $this->assertSame('private, max-age=3600', Yii::$app->response->headers->get('Cache-Control'));

        // Installations with a suitable shared cache can allow it
        Yii::$app->getModule('file')->downloadCacheControl = 'public, max-age=600';
        $action = new DownloadAction('download', new FileController('file', Yii::$app->getModule('file')));
        $this->assertTrue($action->beforeRun());
        $this->assertSame('public, max-age=600', Yii::$app->response->headers->get('Cache-Control'));
    }

    private function createFile(array $attributes = []): File
    {
        $file = new File();
        $file->file_name = 'test.txt';
        $this->assertTrue($file->save());

        if ($attributes !== []) {
            $file->updateAttributes($attributes);
        }

        return $file;
    }
}
