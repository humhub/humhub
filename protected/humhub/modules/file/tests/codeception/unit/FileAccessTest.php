<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\file;

use humhub\libs\BasePermission;
use humhub\modules\comment\models\Comment;
use humhub\modules\content\models\Content;
use humhub\modules\file\actions\DownloadAction;
use humhub\modules\file\components\FileManager;
use humhub\modules\file\controllers\FileController;
use humhub\modules\file\Events;
use humhub\modules\file\models\File;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use humhub\modules\user\permissions\ViewAboutPage;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;

class FileAccessTest extends HumHubDbTestCase
{
    public function testUnassignedFileIsOnlyViewableByCreator(): void
    {
        $file = $this->createFile(['created_by' => 2]);

        $this->assertTrue($file->canView(User::findOne(2)));
        $this->assertFalse($file->canView(User::findOne(3)));
        $this->assertFalse($file->canView());
    }

    public function testPublicFileIsViewableByEveryone(): void
    {
        $file = $this->createFile(['created_by' => 2, 'public' => 1]);

        $this->assertTrue($file->canView(User::findOne(2)));
        $this->assertTrue($file->canView(User::findOne(3)));
        $this->assertTrue($file->canView());
    }

    public function testPublicFlagOverridesObjectPermissions(): void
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

    public function testStandaloneFileCannotBeDeletedViaGenericApi(): void
    {
        $file = $this->createFile(['created_by' => 2, 'standalone' => 1, 'public' => 1]);

        $this->assertFalse($file->canDelete(User::findOne(2)));
        $this->assertFalse($file->canDelete(User::findOne(1)));
    }

    public function testFileOfCommentCanBeDeletedByCommentAuthorOnly(): void
    {
        // Post 3 was written by User1, the comment by User2
        self::becomeUser('User2');
        $comment = new Comment(['message' => 'With a file', 'content_id' => Post::findOne(['id' => 3])->content->id]);
        $this->assertTrue($comment->save());
        $file = $this->createFile(['created_by' => 3, 'object_model' => Comment::class, 'object_id' => $comment->id]);

        $this->assertTrue($file->canDelete());

        // A moderator may delete the whole comment (see Comment::canDelete()), but not edit it or remove its files
        self::becomeUser('Admin');
        $this->assertFalse($file->canDelete());

        // The author of the commented content
        self::becomeUser('User1');
        $this->assertFalse($file->canDelete());
    }

    public function testUnassignedFileCanBeDeleted(): void
    {
        $file = $this->createFile(['created_by' => 2]);

        $this->assertTrue($file->canDelete(User::findOne(2)));
    }

    public function testUnassignedFileCannotBeDeletedByNonCreator(): void
    {
        $file = $this->createFile(['created_by' => 2]);

        $this->assertFalse($file->canDelete(User::findOne(3)));
        $this->assertFalse($file->canDelete());
    }

    public function testUnassignedFileCannotBeAttachedByNonCreator(): void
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
        $this->assertEmpty($file->object_model);
        $this->assertFalse($file->isAssigned());
    }

    public function testUnassignedFileCanBeAttachedByCreator(): void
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

    public function testCronCleanupKeepsStandaloneFiles(): void
    {
        $standalone = $this->createFile(['standalone' => 1]);
        $unassigned = $this->createFile();

        $outdated = date('Y-m-d H:i:s', time() - 60 * 60 * 24 * 3);
        $standalone->updateAttributes(['created_at' => $outdated]);
        $unassigned->updateAttributes(['created_at' => $outdated]);

        Events::onCronDailyRun(new Event(['sender' => new class {
            public function stdout($string, ...$args): void
            {
            }
        }]));

        $this->assertInstanceOf(File::class, File::findOne(['id' => $standalone->id]));
        $this->assertNull(File::findOne(['id' => $unassigned->id]));
    }

    public function testPrivateSpaceFileIsOnlyViewableWithSpaceAccess(): void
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

    public function testPrivateSpaceFileIsNotViewableByFormerMember(): void
    {
        $space = Space::findOne(5);
        $file = $this->createSpaceFile($space);

        self::becomeUser('Admin');
        $this->assertTrue($space->removeMember(2));
        self::logout();

        $this->assertFalse($file->canView(User::findOne(2)));
    }

    public function testPrivateSpaceFileAccessOfSystemAdminFollowsModuleSetting(): void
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

    public function testRegisteredOnlySpaceFileIsNotViewableByGuests(): void
    {
        self::allowGuestAccess();
        $file = $this->createSpaceFile(Space::findOne(1));

        // User3 (ID 4) is no member of Space 1
        $this->assertTrue($file->canView(User::findOne(4)));
        $this->assertFalse($file->canView());
    }

    public function testPublicSpaceFileFollowsGuestAccessSetting(): void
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

    public function testProfileFileIsOnlyViewableWithTheAboutPage(): void
    {
        $owner = User::findOne(2);
        $file = $this->createProfileFile($owner);

        // Without friendships the About page is open to all users
        $this->assertTrue($this->canView($file, 2));
        $this->assertTrue($this->canView($file, 3));
        $this->assertFalse($this->canView($file));

        // With friendships only to friends
        self::enableFriendships();
        $this->assertTrue($this->canView($file, 2));
        $this->assertFalse($this->canView($file, 3));
        // ... and to user managers, who edit the profile in the administration
        $this->assertTrue($this->canView($file, 1));

        self::enableFriendships(false);
        $owner->getPermissionManager()->setGroupState(User::USERGROUP_USER, ViewAboutPage::class, BasePermission::STATE_DENY);
        $this->assertFalse($this->canView($file, 3));
        $this->assertTrue($this->canView($file, 1));
    }

    public function testProfileFileFollowsGuestAccessOfTheAboutPage(): void
    {
        $owner = User::findOne(2);
        $owner->updateAttributes(['visibility' => User::VISIBILITY_ALL]);
        $file = $this->createProfileFile($owner);

        self::allowGuestAccess();
        // Guests are not allowed on the About page by default
        $this->assertFalse($this->canView($file));

        $owner->getPermissionManager()->setGroupState(User::USERGROUP_GUEST, ViewAboutPage::class, BasePermission::STATE_ALLOW);
        $this->assertTrue($this->canView($file));

        $owner->updateAttributes(['visibility' => User::VISIBILITY_REGISTERED_ONLY]);
        $this->assertFalse($this->canView($file));

        $owner->updateAttributes(['visibility' => User::VISIBILITY_ALL]);
        self::allowGuestAccess(false);
        $this->assertFalse($this->canView($file));
    }

    public function testProfileFileIsNotViewableWhenBlockedOrTheAccountIsInactive(): void
    {
        $owner = User::findOne(2);
        $file = $this->createProfileFile($owner);

        // User1 blocks User2
        $this->assertTrue(User::findOne(3)->blockForUser($owner));
        $this->assertFalse($this->canView($file, 3));
        $this->assertTrue($this->canView($file, 4));

        foreach ([User::STATUS_DEACTIVATED, User::STATUS_NEED_APPROVAL, User::STATUS_SOFT_DELETED] as $status) {
            $owner->updateAttributes(['status' => $status]);
            $this->assertFalse($this->canView($file, 4));
            $this->assertTrue($this->canView($file, 1));
        }
    }

    /**
     * A file uploaded into a Markdown field of the profile, see HForm::save()
     */
    private function createProfileFile(User $owner): File
    {
        $file = $this->createFile(['created_by' => $owner->id]);
        (new FileManager(['record' => $owner->profile]))->attach($file, true);
        $file->refresh();
        $this->assertTrue($file->isAssignedTo($owner->profile));

        return $file;
    }

    /**
     * Checks the access with freshly loaded records, as in a new request
     */
    private function canView(File $file, ?int $userId = null): bool
    {
        return File::findOne(['id' => $file->id])->canView($userId === null ? null : User::findOne($userId));
    }

    public function testDownloadTokenOnlyResolvesEnabledUsers(): void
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

    public function testDownloadIsNotCacheableBySharedCaches(): void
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
