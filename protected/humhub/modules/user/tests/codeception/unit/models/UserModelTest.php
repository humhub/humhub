<?php

namespace tests\codeception\unit\models;

use humhub\modules\admin\permissions\ManageAllContent;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Invite;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\db\ActiveQuery;

class UserModelTest extends HumHubDbTestCase
{
    public function testReturnArrayOfRules()
    {
        $model = new User();
        $model->scenario = 'registration_email';
        $this->assertTrue(is_array($model->rules()));
    }

    public function testReturnArrayOfAttributeLabels()
    {
        $model = new User();
        $this->assertTrue(is_array($model->attributeLabels()));
    }

    public function testReturnArrayOfScenarios()
    {
        $model = new User();
        $this->assertTrue(is_array($model->scenarios()));
        $this->assertTrue(array_key_exists('login', $model->scenarios()));
        $this->assertTrue(array_key_exists('editAdmin', $model->scenarios()));
        $this->assertTrue(array_key_exists('registration_email', $model->scenarios()));
        $this->assertTrue(array_key_exists('registration', $model->scenarios()));
    }

    public function testFindIdentityByAccessToken()
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertEquals($user, User::findIdentityByAccessToken($user->guid));
    }

    public function testCheckForSystemAdmin()
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertTrue($user->super_admin);

        $user = User::findOne(['username' => 'User1']);
        $this->assertFalse($user->super_admin);
    }

    public function testManageAllContentPermission()
    {
        $user = User::findOne(['username' => 'User2']);
        $this->assertFalse($user->canManageAllContent());

        Yii::$app->getModule('admin')->enableManageAllContentPermission = true;

        $this->assertFalse($user->canManageAllContent());

        self::setGroupPermission(3, new ManageAllContent());

        $this->assertTrue($user->canManageAllContent());
    }

    public function testGetProfileInfo()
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

    public function testReturnAuthKey()
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertEquals($user->guid, $user->getAuthKey());
    }

    public function testValidateAuthKey()
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertTrue($user->validateAuthKey($user->guid));
    }

    public function testReturnPasswordRelationship()
    {
        $model = new User();
        $this->assertTrue($model->getCurrentPassword() instanceof ActiveQuery);
    }

    public function testHasGroup()
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertTrue($user->hasGroup());
    }

    public function testReturnDisplayName()
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertEquals('Admin Tester', $user->getDisplayName());

        Yii::$app->settings->set('displayNameFormat', '');

        Yii::$app->runtimeCache->flush();
        $this->assertEquals('Admin', $user->getDisplayName());

        $userModule = Yii::$app->getModule('user');
        $userModule->displayNameCallback = (fn() => 'Callback display name');

        Yii::$app->runtimeCache->flush();
        $this->assertEquals('Callback display name', $user->getDisplayName());
    }

    public function testSetUpApproved()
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

    public function testSetUpApprovedWithoutSession()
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

    public function testSetUpApprovedUsesInviteOfEmailInOtherAsciiCase()
    {
        // Neither a default space nor a space of the default group
        $space = Space::findOne(['name' => 'Space 2']);
        $invite = $this->createSpaceInvite('Ivan@Partner.example', $space);

        $user = $this->registerByAuthClient('ivan', 'ivan@partner.example');

        $this->assertTrue($space->isMember($user->id));
        $this->assertNull(Invite::findOne(['id' => $invite->id]));
    }

    public function testSetUpApprovedIgnoresInviteOfLookalikeEmail()
    {
        $space = Space::findOne(['name' => 'Space 2']);
        $invite = $this->createSpaceInvite('ivan@partner.example', $space);

        // The collation utf8mb4_unicode_ci treats it as equal to ivan@partner.example
        $user = $this->registerByAuthClient('lookalike', 'ivan@pärtner.example');

        $this->assertFalse($space->isMember($user->id));
        $this->assertNotNull(Invite::findOne(['id' => $invite->id]));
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

    public function testIsCurrentUser()
    {
        $user = User::findOne(['username' => 'Admin']);
        $this->assertFalse($user->isCurrentUser());
        $this->assertFalse($user->is(null));

        Yii::$app->user->setIdentity($user);
        $this->assertTrue($user->isCurrentUser());
    }

    public function testLegacyTimeZoneOfTheBrowserIsReplacedByItsCurrentName()
    {
        $timeZones = [
            'Asia/Calcutta' => 'Asia/Kolkata',
            'Europe/Kiev' => 'Europe/Kyiv',
            'America/Buenos_Aires' => 'America/Argentina/Buenos_Aires',
            'Europe/Berlin' => 'Europe/Berlin',
        ];
        foreach ($timeZones as $reported => $expected) {
            $user = new User(['time_zone' => $reported]);
            $user->validate(['time_zone']);
            $this->assertSame($expected, $user->getAttribute('time_zone'));
        }

        $user = new User(['time_zone' => 'Unknown/Zone']);
        $user->validate(['time_zone']);
        $this->assertNull($user->getAttribute('time_zone'));
    }
}
