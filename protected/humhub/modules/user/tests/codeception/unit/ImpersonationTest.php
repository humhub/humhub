<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit;

use Codeception\Attribute\DataProvider;
use humhub\components\access\ControllerAccess;
use humhub\libs\BasePermission;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\content\actions\ContentContainerStream;
use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\components\Impersonation;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use ReflectionProperty;
use Yii;
use yii\log\Logger;

/**
 * Tests the impersonation state and restrictions provided by [[Impersonation]] (`Yii::$app->user->impersonation`).
 *
 * The fixture setup used here:
 *  - `Admin` (id 1) may impersonate, `User1` (id 2) is the impersonated user
 *  - Space 3 is visible for all, `Admin`, `User1` and `User2` are members
 *  - Space 5 is a private (invisible) space, `Admin` and `User1` are members
 *
 * @since 1.19
 */
class ImpersonationTest extends HumHubDbTestCase
{
    protected $fixtureConfig = ['default'];

    /**
     * Space 3 of the fixtures: visibility "Visible for all", `User1` is a member
     */
    private const VISIBLE_SPACE_ID = 3;

    /**
     * Space 5 of the fixtures: visibility "Private (Invisible)", `User1` is a member
     */
    private const PRIVATE_SPACE_ID = 5;

    public function _before(): void
    {
        parent::_before();

        Content::deleteAll();

        Yii::$app->user->impersonation->allowPrivateContentAccess = false;
        Yii::$app->user->impersonation->log = true;
        Yii::$app->getModule('admin')->allowUserImpersonate = true;
    }

    /**
     * All configuration combinations with their expected effect:
     * [allowPrivateContentAccess, log]
     */
    public static function configurationProvider(): array
    {
        return [
            'private content hidden, logged (default)' => [false, true],
            'private content hidden, not logged' => [false, false],
            'full access, logged' => [true, true],
            'full access, not logged' => [true, false],
        ];
    }

    public function testDefaults(): void
    {
        $impersonation = new Impersonation();

        $this->assertTrue(
            $impersonation->allowPrivateContentAccess,
            'By default private content stays accessible while impersonating',
        );
        $this->assertTrue($impersonation->log, 'By default impersonations are logged');
    }

    public function testComponentConfiguration(): void
    {
        Yii::$app->user->impersonation = ['allowPrivateContentAccess' => false, 'log' => false];

        $this->assertFalse(Yii::$app->user->impersonation->allowPrivateContentAccess);
        $this->assertFalse(Yii::$app->user->impersonation->log);
    }

    public function testStartAndStop(): void
    {
        $this->becomeUser('Admin');
        $this->assertFalse(Yii::$app->user->impersonation->isActive());

        $this->impersonate('User1');
        $this->assertSame('Admin', Yii::$app->user->impersonation->getImpersonator()->username);

        $this->assertTrue(Yii::$app->user->impersonation->stop());
        $this->assertFalse(Yii::$app->user->impersonation->isActive());
        $this->assertSame('Admin', Yii::$app->user->getIdentity()->username);
    }

    public function testStartWithoutPermission(): void
    {
        $this->becomeUser('User3');
        $user2 = User::findOne(['username' => 'User2']);

        $this->assertFalse(Yii::$app->user->impersonation->canStart($user2));
        $this->assertFalse(Yii::$app->user->impersonation->start($user2));
        $this->assertFalse(Yii::$app->user->impersonation->isActive());
        $this->assertSame('User3', Yii::$app->user->getIdentity()->username);
    }

    public function testCannotStartForTheCurrentUser(): void
    {
        $this->becomeUser('Admin');

        $this->assertFalse(Yii::$app->user->impersonation->canStart(User::findOne(['username' => 'Admin'])));
    }

    public function testDelegatedAdminCannotImpersonateUsersWithMoreAdminPermissions(): void
    {
        self::setGroupPermission(3, new ManageUsers());
        $group = new Group(['name' => 'Settings managers']);
        $this->assertTrue($group->save(false));
        $group->addUser(User::findOne(['username' => 'User3']));
        self::setGroupPermission($group->id, new ManageSettings());

        $this->becomeUser('User2');

        $this->assertTrue(Yii::$app->user->impersonation->canStart(User::findOne(['username' => 'User1'])));
        $this->assertFalse(Yii::$app->user->impersonation->canStart(User::findOne(['username' => 'Admin'])));
        $this->assertFalse(
            Yii::$app->user->impersonation->canStart(User::findOne(['username' => 'User3'])),
            'Impersonating must not give the permission to manage the settings',
        );

        self::setGroupPermission(3, new ManageSettings());
        $this->assertTrue(Yii::$app->user->impersonation->canStart(User::findOne(['username' => 'User3'])));
    }

    public function testCheckKeepsAValidImpersonation(): void
    {
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        Yii::$app->user->impersonation->check();

        $this->assertTrue(Yii::$app->user->impersonation->isActive());
        $this->assertSame('User1', Yii::$app->user->getIdentity()->username);
    }

    public function testImpersonationEndsWhenTheImpersonatorLosesThePermission(): void
    {
        self::setGroupPermission(3, new ManageUsers());
        $this->becomeUser('User2');
        $this->impersonate('User1');

        self::setGroupPermission(3, new ManageUsers(), BasePermission::STATE_DENY);
        Yii::$app->user->impersonation->check();

        $this->assertFalse(Yii::$app->user->impersonation->isActive());
        $this->assertSame('User2', Yii::$app->user->getIdentity()->username, 'Back to the own account');
    }

    public function testImpersonationEndsWhenTheImpersonatorIsDisabled(): void
    {
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        User::updateAll(['status' => User::STATUS_DISABLED], ['username' => 'Admin']);
        Yii::$app->user->impersonation->check();

        $this->assertFalse(Yii::$app->user->impersonation->isActive());
        $this->assertTrue(Yii::$app->user->isGuest);
    }

    public function testImpersonationEndsWhenTheLoginOfTheImpersonatorIsRevoked(): void
    {
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        // E.g. a new password, or a logout of all other devices
        User::updateAll(['auth_key' => Yii::$app->security->generateRandomString(32)], ['username' => 'Admin']);

        $this->assertNull(Yii::$app->user->impersonation->getImpersonator());
        $this->assertTrue(Yii::$app->user->impersonation->stop());
        $this->assertTrue(Yii::$app->user->isGuest, 'Stopping does not restore the revoked login');
    }

    /**
     * The impersonation is checked whenever the identity is restored from the session, i.e. on every request
     */
    public function testImpersonationIsCheckedWhenTheSessionIsRestored(): void
    {
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        User::updateAll(['status' => User::STATUS_DISABLED], ['username' => 'Admin']);
        // Next request: the user component restores the identity from the session
        (new ReflectionProperty(\yii\web\User::class, '_identity'))->setValue(Yii::$app->user, false);

        $this->assertNull(Yii::$app->user->getIdentity());
        $this->assertFalse(Yii::$app->user->impersonation->isActive());
    }

    public function testCanBeDisabledCompletely(): void
    {
        Yii::$app->getModule('admin')->allowUserImpersonate = false;

        $this->becomeUser('Admin');

        $this->assertFalse(Yii::$app->user->impersonation->canStart(User::findOne(['username' => 'User1'])));
    }

    /**
     * An API request authenticated by the browser session runs with a session-less user
     * component, so `enableSession` alone would report "no impersonation" and the
     * private-content restriction would silently not apply to the platform's own frontend
     * calling the API while impersonating.
     *
     * @see \humhub\modules\user\components\User::isSessionBased()
     * @see \humhub\components\api\SessionAuth
     */
    public function testIsActiveOnASessionAuthenticatedApiRequest(): void
    {
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        // Mirrors what the API base controller pins for every API request
        Yii::$app->user->enableSession = false;
        $this->assertFalse(
            Yii::$app->user->impersonation->isActive(),
            'A stateless (token) API request must not count as an impersonating session',
        );
        $this->assertTrue(Yii::$app->user->impersonation->canAccessPrivateContent());

        Yii::$app->user->sessionAuthenticated = true;
        $this->assertTrue(
            Yii::$app->user->impersonation->isActive(),
            'A session-authenticated API request is the browser session and must be restricted',
        );
        $this->assertFalse(Yii::$app->user->impersonation->canAccessPrivateContent());
    }

    public function testOnlyTheUserIdIsStoredInTheSession(): void
    {
        $this->becomeUser('Admin');
        $adminId = Yii::$app->user->getIdentity()->id;

        $this->impersonate('User1');

        $data = Yii::$app->session->get(Impersonation::SESSION_KEY);
        $this->assertIsArray($data, 'The session must not hold a serialized user record');
        $this->assertSame($adminId, $data['id']);
    }

    #[DataProvider('configurationProvider')]
    public function testCanAccessPrivateContent(bool $allowPrivateContentAccess, bool $log): void
    {
        $this->configureImpersonation($allowPrivateContentAccess, $log);

        $this->becomeUser('Admin');
        $this->assertTrue(
            Yii::$app->user->impersonation->canAccessPrivateContent(),
            'A user who does not impersonate is never restricted',
        );

        $this->impersonate('User1');
        $this->assertSame($allowPrivateContentAccess, Yii::$app->user->impersonation->canAccessPrivateContent());

        $this->assertTrue(Yii::$app->user->impersonation->stop());
        $this->assertTrue(
            Yii::$app->user->impersonation->canAccessPrivateContent(),
            'The restriction is lifted once the impersonation has been stopped',
        );
    }

    #[DataProvider('configurationProvider')]
    public function testImpersonationIsLogged(bool $allowPrivateContentAccess, bool $log): void
    {
        $this->configureImpersonation($allowPrivateContentAccess, $log);

        $admin = $this->becomeUser('Admin');
        $user1 = User::findOne(['username' => 'User1']);
        $expectedMessage = sprintf(
            'User "%s" (ID: %d) impersonates user "%s" (ID: %d).',
            $admin->displayName,
            $admin->id,
            $user1->displayName,
            $user1->id,
        );

        static::logInitialize();

        $this->impersonate('User1');

        if ($log) {
            static::assertLog($expectedMessage, Logger::LEVEL_WARNING, ['user']);
        } else {
            static::assertNotLog($expectedMessage, Logger::LEVEL_WARNING, ['user']);
        }

        static::logReset();
    }

    #[DataProvider('configurationProvider')]
    public function testPrivateContentIsHidden(bool $allowPrivateContentAccess, bool $log): void
    {
        $space = Space::findOne(['id' => self::VISIBLE_SPACE_ID]);
        $publicContent = $this->createPost($space, Content::VISIBILITY_PUBLIC);
        $privateContent = $this->createPost($space, Content::VISIBILITY_PRIVATE);

        $this->configureImpersonation($allowPrivateContentAccess, $log);
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        $this->assertTrue(
            $publicContent->canView(),
            'Public content stays visible in every impersonation mode',
        );
        $this->assertSame(
            $allowPrivateContentAccess,
            $privateContent->canView(),
            'Private content of a space the impersonated user is a member of',
        );

        $this->assertSame(
            $allowPrivateContentAccess ? 2 : 1,
            (int)Post::find()->readable()->count(),
            'Readable content query',
        );
    }

    /**
     * Pinned content and drafts are loaded by their own copies of the stream query
     */
    #[DataProvider('configurationProvider')]
    public function testPrivatePinnedContentAndDraftsAreHiddenInTheStream(bool $allowPrivateContentAccess, bool $log): void
    {
        $space = Space::findOne(['id' => self::VISIBLE_SPACE_ID]);
        $pinnedContent = $this->createPost($space, Content::VISIBILITY_PRIVATE);
        $pinnedContent->pin();
        $draft = $this->createPost($space, Content::VISIBILITY_PRIVATE, 'User1');
        $draft->updateAttributes(['state' => Content::STATE_DRAFT]);

        $this->configureImpersonation($allowPrivateContentAccess, $log);
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        $stream = new ContentContainerStream('stream', Yii::$app->controller, ['contentContainer' => $space, 'limit' => 10]);
        $ids = array_map(static fn(\humhub\modules\content\models\Content $entry) => $entry->id, $stream->getStreamQuery()->all());

        $this->assertSame($allowPrivateContentAccess, in_array($pinnedContent->id, $ids), 'Pinned private content');
        $this->assertSame($allowPrivateContentAccess, in_array($draft->id, $ids), 'Private draft');
    }

    #[DataProvider('configurationProvider')]
    public function testLiveUpdatesOfPrivateContentAreHidden(bool $allowPrivateContentAccess, bool $log): void
    {
        $user1 = User::findOne(['username' => 'User1']);
        $space = Space::findOne(['id' => self::VISIBLE_SPACE_ID]);

        $this->configureImpersonation($allowPrivateContentAccess, $log);
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        $legitimation = Yii::$app->getModule('live')->getLegitimateContentContainerIds($user1);

        $this->assertSame(
            $allowPrivateContentAccess,
            in_array($space->contentcontainer_id, $legitimation[Content::VISIBILITY_PRIVATE]),
            'Private content of the Spaces the impersonated user is a member of',
        );
        $this->assertSame(
            $allowPrivateContentAccess,
            in_array($user1->contentcontainer_id, $legitimation[Content::VISIBILITY_OWNER]),
            'Private content of the own profile',
        );
        $this->assertContains($space->contentcontainer_id, array_merge(...array_values($legitimation)), 'Public content');
    }

    #[DataProvider('configurationProvider')]
    public function testOwnPrivateContentIsHidden(bool $allowPrivateContentAccess, bool $log): void
    {
        $user1 = User::findOne(['username' => 'User1']);
        $ownContent = $this->createPost($user1, Content::VISIBILITY_PRIVATE, 'User1');

        $this->configureImpersonation($allowPrivateContentAccess, $log);
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        $this->assertSame(
            $allowPrivateContentAccess,
            $ownContent->canView(),
            'Private content of the impersonated user itself is hidden as well',
        );
        $this->assertSame(
            $allowPrivateContentAccess,
            $ownContent->canEdit(),
            'Editing own private content follows the impersonation setting',
        );
    }

    public function testCanCreatePostsWithRestrictedImpersonation(): void
    {
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        $profile = Yii::$app->user->identity;
        $space = Space::findOne(self::VISIBLE_SPACE_ID);
        $space->default_content_visibility = Content::VISIBILITY_PRIVATE;

        foreach ([$profile, $space] as $container) {
            $post = new Post($container, ['message' => 'New post during impersonation']);

            $this->assertFalse($post->content->isPublic());
            $this->assertTrue($post->content->canEdit(), 'The post creation permission remains available');
            $this->assertTrue($post->save());
            $this->assertSame(Content::VISIBILITY_PRIVATE, $post->content->visibility);
            $this->assertFalse($post->content->canEdit(), 'The persisted private post cannot be edited');
        }
    }

    #[DataProvider('configurationProvider')]
    public function testPrivateSpaceIsNotAccessible(bool $allowPrivateContentAccess, bool $log): void
    {
        $this->configureImpersonation($allowPrivateContentAccess, $log);
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        $privateSpace = Space::findOne(['id' => self::PRIVATE_SPACE_ID]);
        $this->assertSame(Space::VISIBILITY_NONE, (int)$privateSpace->visibility);
        $this->assertTrue($privateSpace->isMember(), 'The impersonated user is a member of the private space');

        $this->assertSame(
            $allowPrivateContentAccess,
            $privateSpace->canAccessPrivateContent(),
            'Access to the private content of a private space',
        );

        $this->assertSame(
            $allowPrivateContentAccess,
            Space::find()->visible()->andWhere(['space.id' => self::PRIVATE_SPACE_ID])->exists(),
            'The private space is hidden from space listings',
        );

        $visibleSpace = Space::findOne(['id' => self::VISIBLE_SPACE_ID]);
        $this->assertTrue(
            Space::find()->visible()->andWhere(['space.id' => self::VISIBLE_SPACE_ID])->exists(),
            'A space which is visible for all stays listed in every impersonation mode',
        );
        $this->assertSame(
            $allowPrivateContentAccess,
            $visibleSpace->canAccessPrivateContent(),
            'Access to the private content of a space which is visible for all',
        );
    }

    #[DataProvider('configurationProvider')]
    public function testControllerAccessRule(bool $allowPrivateContentAccess, bool $log): void
    {
        $this->configureImpersonation($allowPrivateContentAccess, $log);
        $this->becomeUser('Admin');

        $this->assertTrue($this->runDenyImpersonatedRule(), 'A user who does not impersonate has access');

        $this->impersonate('User1');

        $this->assertSame($allowPrivateContentAccess, $this->runDenyImpersonatedRule());
    }

    public function testStopFailsClosedWhenTheImpersonatorCannotBeRestored(): void
    {
        $this->becomeUser('Admin');
        $adminId = Yii::$app->user->getIdentity()->id;

        $this->impersonate('User1');

        User::updateAll(['status' => User::STATUS_DISABLED], ['id' => $adminId]);

        $this->assertTrue(Yii::$app->user->impersonation->isActive());
        $this->assertFalse(
            Yii::$app->user->impersonation->canAccessPrivateContent(),
            'The restriction stays in place even when the impersonator cannot be resolved',
        );
        $this->assertNull(Yii::$app->user->impersonation->getImpersonator());

        $this->assertTrue(Yii::$app->user->impersonation->stop());
        $this->assertTrue(
            Yii::$app->user->isGuest,
            'The session is logged out instead of silently continuing as the impersonated user',
        );
    }

    public function testLegacySessionMarkerFailsClosed(): void
    {
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        // Sessions written before 1.19 stored the serialized user record instead of the id
        Yii::$app->session->set(Impersonation::SESSION_KEY, User::findOne(['username' => 'Admin']));

        $this->assertTrue(Yii::$app->user->impersonation->isActive());
        $this->assertFalse(Yii::$app->user->impersonation->canAccessPrivateContent());
        $this->assertNull(Yii::$app->user->impersonation->getImpersonator());

        $this->assertTrue(Yii::$app->user->impersonation->stop());
        $this->assertTrue(Yii::$app->user->isGuest);
    }

    public function testLogoutWithoutDestroyingTheSessionEndsTheImpersonation(): void
    {
        $this->becomeUser('Admin');
        $this->impersonate('User1');

        // E.g. on an expired auth timeout or a logout with a pending single logout response
        Yii::$app->user->logout(false);

        $this->assertFalse(Yii::$app->user->impersonation->isActive());
        $this->assertNull(Yii::$app->session->get(Impersonation::SESSION_KEY));
    }

    public function testLoginEndsAStaleImpersonation(): void
    {
        $this->becomeUser('Admin');
        $this->impersonate('User1');
        $this->logout();

        // Session marker left over from an impersonation which was never stopped
        Yii::$app->session->set(Impersonation::SESSION_KEY, ['id' => 1, 'duration' => 0]);

        $this->assertTrue(Yii::$app->user->login(User::findOne(['username' => 'User1'])));

        $this->assertFalse(Yii::$app->user->impersonation->isActive());
        $this->assertTrue(
            Space::findOne(['id' => self::PRIVATE_SPACE_ID])->canAccessPrivateContent(),
            'A regular login has full access to the private spaces of the user',
        );
    }

    private function runDenyImpersonatedRule(): bool
    {
        $access = new ControllerAccess(['action' => 'index']);
        $access->setRules([
            [ControllerAccess::RULE_DENY_IMPERSONATED],
        ]);

        return $access->run();
    }

    private function configureImpersonation(bool $allowPrivateContentAccess, bool $log): void
    {
        Yii::$app->user->impersonation->allowPrivateContentAccess = $allowPrivateContentAccess;
        Yii::$app->user->impersonation->log = $log;
    }

    private function impersonate(string $userName): void
    {
        $this->assertFalse(Yii::$app->user->impersonation->isActive());

        $this->assertTrue(Yii::$app->user->impersonation->start(User::findOne(['username' => $userName])));

        $this->assertTrue(Yii::$app->user->impersonation->isActive());
        $this->assertSame($userName, Yii::$app->user->getIdentity()->username);
    }

    private function createPost($container, int $visibility, string $authorUserName = 'User2'): Content
    {
        $this->becomeUser($authorUserName);

        $post = new Post(['message' => 'Test Content']);
        $post->content->container = $container;
        $post->content->visibility = $visibility;

        $this->assertTrue($post->save());

        $this->logout();

        return $post->content;
    }
}
