<?php

declare(strict_types=1);

namespace tests\codeception\unit\models;

use humhub\libs\BasePermission;
use humhub\modules\admin\permissions\ManageAllContent;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\space\permissions\CreatePublicSpace;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\Invite;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\db\ActiveQuery;

class UserModelTest extends HumHubDbTestCase
{
    public function testReturnArrayOfRules(): void
    {
        $model = new User();
        $model->scenario = 'registration_email';
        $this->assertIsArray($model->rules());
    }

    public function testReturnArrayOfAttributeLabels(): void
    {
        $model = new User();
        $this->assertIsArray($model->attributeLabels());
    }

    public function testReturnArrayOfScenarios(): void
    {
        $model = new User();
        $this->assertIsArray($model->scenarios());
        $this->assertArrayHasKey('login', $model->scenarios());
        $this->assertArrayHasKey('editAdmin', $model->scenarios());
        $this->assertArrayHasKey('registration_email', $model->scenarios());
        $this->assertArrayHasKey('registration', $model->scenarios());
    }

    public function testFindIdentityByAccessToken(): void
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertEquals($user, User::findIdentityByAccessToken($user->guid));
    }

    public function testCheckForSystemAdmin(): void
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertTrue($user->super_admin);

        $user = User::findOne(['username' => 'User1']);
        $this->assertFalse($user->super_admin);
    }

    public function testManageAllContentPermission(): void
    {
        $user = User::findOne(['username' => 'User2']);
        $this->assertFalse($user->canManageAllContent());

        Yii::$app->getModule('admin')->enableManageAllContentPermission = true;

        $this->assertFalse($user->canManageAllContent());

        self::setGroupPermission(3, new ManageAllContent());

        $this->assertTrue($user->canManageAllContent());
    }

    public function testHoldsAdminPermissionsOf(): void
    {
        $admin = User::findOne(['username' => 'Admin']);
        $user1 = User::findOne(['username' => 'User1']);
        $userManager = User::findOne(['username' => 'User2']);
        $settingsManager = $this->createSettingsManager();

        self::setGroupPermission(3, new ManageUsers());

        $this->assertTrue($admin->holdsAdminPermissionsOf($settingsManager));
        $this->assertFalse($userManager->holdsAdminPermissionsOf($admin), 'Only System Administrators hold the permissions of a System Administrator');
        $this->assertTrue($userManager->holdsAdminPermissionsOf($user1), 'A user without admin permissions');
        $this->assertFalse(
            $userManager->holdsAdminPermissionsOf($settingsManager),
            'The user manager does not hold the permission to manage the settings',
        );
        $this->assertFalse($settingsManager->holdsAdminPermissionsOf($userManager));

        // The permissions to create Spaces grant no administration rights
        self::setGroupPermission($settingsManager->groups[0]->id, new CreatePublicSpace());
        self::setGroupPermission(3, new CreatePublicSpace(), BasePermission::STATE_DENY);
        self::setGroupPermission(3, new ManageSettings());
        $this->assertTrue($userManager->holdsAdminPermissionsOf($settingsManager));
    }

    public function testAdministrableByLeavesOutUsersWithMoreAdminPermissions(): void
    {
        $userManager = User::findOne(['username' => 'User2']);
        $settingsManager = $this->createSettingsManager();

        self::setGroupPermission(3, new ManageUsers());

        $ids = User::find()->administrableBy($userManager)->select('user.id')->column();
        $this->assertContains(User::findOne(['username' => 'User1'])->id, $ids);
        $this->assertNotContains($settingsManager->id, $ids);
        $this->assertNotContains(User::findOne(['username' => 'Admin'])->id, $ids);

        self::setGroupPermission(3, new ManageSettings());

        $ids = User::find()->administrableBy($userManager)->select('user.id')->column();
        $this->assertContains($settingsManager->id, $ids);
        $this->assertNotContains(User::findOne(['username' => 'Admin'])->id, $ids);
    }

    /**
     * User3 in a new group which holds the permission to manage the settings
     */
    private function createSettingsManager(): User
    {
        $group = new Group(['name' => 'Settings managers']);
        $this->assertTrue($group->save(false));
        $group->addUser(User::findOne(['username' => 'User3']));
        self::setGroupPermission($group->id, new ManageSettings());

        return User::findOne(['username' => 'User3']);
    }

    public function testGetProfileInfo(): void
    {
        $user = new User();
        $user->scenario = 'registration';
        $user->load([
            'username' => 'uniquename',
        ], '');
        $this->assertTrue($user->validate());
        $this->assertTrue($user->save());

        $this->assertNotNull($user->profile);
    }

    public function testReturnAuthKey(): void
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertEquals($user->guid, $user->getAuthKey());
    }

    public function testValidateAuthKey(): void
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertTrue($user->validateAuthKey($user->guid));
    }

    public function testReturnPasswordRelationship(): void
    {
        $model = new User();
        $this->assertInstanceOf(ActiveQuery::class, $model->getCurrentPassword());
    }

    public function testHasGroup(): void
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertTrue($user->hasGroup());
    }

    public function testReturnDisplayName(): void
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertEquals('Admin Tester', $user->getDisplayName());

        Yii::$app->settings->set('displayNameFormat', '');

        Yii::$app->runtimeCache->flush();
        $this->assertEquals('Admin', $user->getDisplayName());

        $userModule = Yii::$app->getModule('user');
        $userModule->displayNameCallback = (fn(): string => 'Callback display name');

        Yii::$app->runtimeCache->flush();
        $this->assertEquals('Callback display name', $user->getDisplayName());
    }

    public function testSetUpApproved(): void
    {
        Yii::$app->getModule('user')->settings->set('auth.defaultUserProfileVisibility', 2);
        $admin = User::findOne(['username' => 'Admin']);
        $model = new Invite();
        $uniqueEmail = Yii::$app->security->generateRandomString(5) . '@email.com';
        $space1 = Space::findOne(['name' => 'Space 1']);
        $publicSpace1 = Space::findOne(['name' => 'Space 3']);
        $publicSpace2 = Space::findOne(['name' => 'Space 4']);

        $model->load([
            'email' => $uniqueEmail,
            'source' => Invite::SOURCE_INVITE,
            'user_originator_id' => $admin->id,
            'space_invite_id' => $space1->id,
        ], '');
        $this->assertTrue($model->save());

        $user = new User();
        $user->scenario = 'registration_email';
        $user->load([
            'username' => 'uniquename',
            'email' => $uniqueEmail,
        ], '');
        $this->assertTrue($user->validate());
        $this->assertTrue($user->save());

        $this->assertTrue($space1->isMember($user->id));
        $this->assertTrue($publicSpace1->isMember($user->id));
        $this->assertTrue($publicSpace2->isMember($user->id));
    }

    public function testSetUpApprovedWithoutSession(): void
    {
        // Like the console application of a queue worker, e.g. a job creating users
        $this->logout();
        Yii::$app->user->enableSession = false;
        Yii::$app->set('session', null);

        $email = 'approved-without-session@example.com';
        $space = Space::findOne(['name' => 'Space 2']);
        $invite = new Invite([
            'email' => $email,
            'source' => Invite::SOURCE_INVITE,
            'user_originator_id' => User::findOne(['username' => 'Admin'])->id,
            'space_invite_id' => $space->id,
        ]);
        $this->assertTrue($invite->save());

        $user = new User();
        $user->scenario = 'registration_email';
        $user->load(['username' => 'approvedwithoutsession', 'email' => $email], '');
        $this->assertTrue($user->save());

        $this->assertTrue($space->isMember($user->id));
        $this->assertNull(Invite::findOne(['email' => $email]));
    }

    public function testSetUpApprovedUsesInviteOfEmailInOtherAsciiCase(): void
    {
        // Neither a default space nor a space of the default group
        $space = Space::findOne(['name' => 'Space 2']);
        $invite = $this->createSpaceInvite('Ivan@Partner.example', $space);

        $user = $this->registerByAuthClient('ivan', 'ivan@partner.example');

        $this->assertTrue($space->isMember($user->id));
        $this->assertNull(Invite::findOne(['id' => $invite->id]));
    }

    public function testSetUpApprovedIgnoresInviteOfLookalikeEmail(): void
    {
        $space = Space::findOne(['name' => 'Space 2']);
        $invite = $this->createSpaceInvite('ivan@partner.example', $space);

        // The collation utf8mb4_unicode_ci treats it as equal to ivan@partner.example
        $user = $this->registerByAuthClient('lookalike', 'ivan@pärtner.example');

        $this->assertFalse($space->isMember($user->id));
        $this->assertInstanceOf(\humhub\modules\user\models\Invite::class, Invite::findOne(['id' => $invite->id]));
    }

    private function createSpaceInvite(string $email, Space $space): Invite
    {
        $invite = new Invite([
            'email' => $email,
            'source' => Invite::SOURCE_INVITE,
            'user_originator_id' => User::findOne(['username' => 'Admin'])->id,
            'space_invite_id' => $space->id,
        ]);
        $this->assertTrue($invite->save());

        return $invite;
    }

    /**
     * Like the registration form of an auth client, which takes the e-mail address from the auth client
     */
    private function registerByAuthClient(string $username, string $email): User
    {
        $user = new User();
        $user->scenario = User::SCENARIO_REGISTRATION;
        $user->username = $username;
        $user->email = $email;
        $this->assertTrue($user->save());

        return $user;
    }

    public function testIsCurrentUser(): void
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertFalse($user->isCurrentUser());
        $this->assertFalse($user->is(null));

        Yii::$app->user->setIdentity($user);
        $this->assertTrue($user->isCurrentUser());
    }
}
