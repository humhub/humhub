<?php

namespace admin\functional;

use admin\FunctionalTester;
use humhub\modules\activity\components\MailSummary;
use humhub\modules\admin\models\Log;
use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\admin\permissions\ManageModules;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\admin\permissions\SeeAdminInformation;
use humhub\libs\BasePermission;
use humhub\models\Setting;
use humhub\modules\content\models\ContentContainerPermission;
use humhub\modules\content\models\ContentContainerSetting;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupPermission;
use humhub\modules\user\models\User;
use humhub\modules\user\permissions\ViewAboutPage;
use PHPUnit\Framework\Assert;
use ReflectionProperty;
use tests\codeception\_pages\AdminPage;
use Yii;
use yii\helpers\Url;
use yii\log\Logger;

class PermissionCest
{
    public function testSeeAdminInformation(FunctionalTester $I): void
    {
        $I->wantTo('ensure that see admin information permission works');

        $I->loginUserWithoutGroupManagerPermission();
        $I->amGoingTo('try to access admin page without any permissions');

        AdminPage::openBy($I);
        $I->expectTo('see permission denied message');
        $I->seeResponseCodeIs(403);

        $I->amOnRoute('/admin/information');
        $I->expectTo('see permission denied message');
        $I->see('You are not permitted to access this section.');

        $I->setGroupPermission(3, new SeeAdminInformation());

        AdminPage::openBy($I);
        $I->expect('not to see permission denied message');
        $I->dontSee('You are not permitted to access this section.');

        $I->dontSee('Users', '#admin-menu');
        $I->dontSee('Spaces', '#admin-menu');
        $I->dontSee('Modules', '#admin-menu');
        $I->dontSee('Settings', '#admin-menu');
        $I->see('Information', '#admin-menu');

        $I->amOnRoute('/admin/information');
        $I->expect('not to see permission denied message');
        $I->dontSee('You are not permitted to access this section.');
    }

    public function testSeeAdminInformationIsReadOnly(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the see admin information permission changes nothing');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new SeeAdminInformation());

        $I->amOnRoute('/admin/information/database');
        $I->seeResponseCodeIs(200);
        $I->dontSeeElement('a[href*="rebuildSearch"]');

        $I->sendAjaxPostRequest(Url::toRoute(['/admin/information/database', 'rebuildSearch' => 1]));
        $I->seeResponseCodeIs(403);

        $I->sendAjaxPostRequest(Url::toRoute(['/admin/information/database', 'migrate' => 1]));
        $I->seeResponseCodeIs(403);

        (new Log(['level' => Logger::LEVEL_ERROR, 'category' => 'application', 'log_time' => time(), 'message' => 'Sample log entry']))->save(false);

        $I->amOnRoute('/admin/logging');
        $I->seeResponseCodeIs(200);
        $I->see('Sample log entry');
        $I->dontSeeElement('a[href*="flush"]');

        $I->sendAjaxPostRequest(Url::toRoute(['/admin/logging/flush']));
        $I->seeResponseCodeIs(403);
        $I->seeRecord(Log::class, ['message' => 'Sample log entry']);

        $I->setGroupPermission(3, new ManageSettings());

        $I->amOnRoute('/admin/information/database');
        $I->seeElement('a[href*="rebuildSearch"]');

        $I->amOnRoute('/admin/logging');
        $I->seeElement('a[href*="flush"]');
    }

    public function testCanManageUsers(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the manage users permission works as expected');

        $I->loginUserWithoutGroupManagerPermission();

        $I->amOnRoute('/admin/user');
        $I->expectTo('see permission denied message');
        $I->see('You are not permitted to access this section.');

        $I->setGroupPermission(3, new ManageUsers());

        $I->amOnRoute('/admin/user');
        $I->expectTo('not to see permission denied message');
        // The user table island, with "Add new user" among its header actions (props)
        $I->seeElement('data-table');
        $I->seeInSource('Add new user');
        $I->see('Profiles');

        $I->see('Users', '#admin-menu');
        $I->dontSee('Spaces', '#admin-menu');
        $I->dontSee('Modules', '#admin-menu');
        $I->dontSee('Settings', '#admin-menu');
        $I->dontSee('Information', '#admin-menu');

        // A ManageUsers-only holder must not be able to edit the System Administrator's
        // account (e.g. take it over by changing its e-mail) - see checkUserAccess().
        $I->amOnRoute('/admin/user/edit', ['id' => 1]);
        $I->expectTo('be forbidden from editing the System Administrator account');
        $I->seeResponseCodeIs(403);
        $I->see('Forbidden');

        $I->amOnRoute('/admin/user-profile');
        $I->see('Add new field');

        $I->amOnRoute('/admin/authentication');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/group');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/space');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/module');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/setting');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/information');
        $I->see('You are not permitted to access this section.');
    }

    public function testManageUsersCannotEnableDisabledSystemAdmin(FunctionalTester $I): void
    {
        $I->wantTo('ensure that non-admin user managers cannot enable disabled system admins');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageUsers());

        $admin = User::findOne(['username' => 'Admin']);
        $admin->status = User::STATUS_DEACTIVATED;
        $admin->save(false);

        $I->sendAjaxPostRequest(Url::toRoute(['/admin/user/enable', 'id' => $admin->id]));
        $I->seeResponseCodeIs(403);
        $I->seeRecord(User::class, ['id' => $admin->id, 'status' => User::STATUS_DEACTIVATED]);
    }

    public function testManageUsersCannotAdministrateUsersWithMoreAdminPermissions(FunctionalTester $I): void
    {
        $I->wantTo('ensure that user managers cannot administrate users with more admin permissions');

        $group = new Group(['name' => 'Settings managers']);
        $group->save(false);
        $group->addUser(User::findOne(['username' => 'User3']));
        $I->setGroupPermission($group->id, new ManageSettings());

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageUsers());
        $settingsManager = User::findOne(['username' => 'User3']);

        $I->amOnRoute('/admin/user/edit', ['id' => $settingsManager->id]);
        $I->seeResponseCodeIs(403);

        $I->sendAjaxPostRequest(Url::toRoute(['/admin/user/impersonate', 'id' => $settingsManager->id]));
        $I->seeResponseCodeIs(403);

        $I->sendAjaxPostRequest(Url::toRoute(['/admin/user/disable', 'id' => $settingsManager->id]));
        $I->seeResponseCodeIs(403);
        $I->seeRecord(User::class, ['id' => $settingsManager->id, 'status' => User::STATUS_ENABLED]);

        $I->amOnRoute('/admin/user/edit', ['id' => User::findOne(['username' => 'User1'])->id]);
        $I->seeResponseCodeIs(200);
    }

    public function testImpersonationEndsWhenTheImpersonatorLosesThePermission(FunctionalTester $I): void
    {
        $I->wantTo('ensure that an impersonation ends with the next request once the impersonator may no longer start it');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageUsers());

        $I->sendAjaxPostRequest(Url::toRoute(['/admin/user/impersonate', 'id' => User::findOne(['username' => 'User1'])->id]));
        $I->amOnRoute('/dashboard/dashboard');
        Assert::assertSame('User1', Yii::$app->user->getIdentity()->username);
        Assert::assertTrue(Yii::$app->user->impersonation->isActive());

        GroupPermission::deleteAll(['group_id' => 3, 'permission_id' => (new ManageUsers())->id]);
        // The test application keeps the identity and the runtime cache between requests, a new request starts without them
        (new ReflectionProperty(\yii\web\User::class, '_identity'))->setValue(Yii::$app->user, false);
        Yii::$app->runtimeCache->flush();

        $I->amOnRoute('/dashboard/dashboard');
        $I->seeResponseCodeIs(200);
        Assert::assertSame('User2', Yii::$app->user->getIdentity()->username, 'Back to the own account');
        Assert::assertFalse(Yii::$app->user->impersonation->isActive());
    }

    public function testManageUsersCanEnableDisabledNonAdminUser(FunctionalTester $I): void
    {
        $I->wantTo('ensure that non-admin user managers can still enable disabled non-admin users');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageUsers());

        $user = User::findOne(['username' => 'User1']);
        $user->status = User::STATUS_DEACTIVATED;
        $user->save(false);

        $I->sendAjaxPostRequest(Url::toRoute(['/admin/user/enable', 'id' => $user->id]));
        $I->seeResponseCodeIs(302);
        $I->seeRecord(User::class, ['id' => $user->id, 'status' => User::STATUS_ENABLED]);
    }

    public function testCanManageGroups(FunctionalTester $I): void
    {
        $I->wantTo('ensure that see manage groups permission works');

        $I->loginUserWithoutGroupManagerPermission();

        $I->amOnRoute('/admin/user');
        $I->expectTo('see permission denied message');
        $I->see('You are not permitted to access this section.');

        $I->setGroupPermission(3, new ManageGroups());

        $I->amOnRoute('/admin/user');
        $I->expectTo('not to see permission denied message');
        // The user table island, with "Add new user" among its header actions (props)
        $I->seeElement('data-table');
        $I->seeInSource('Add new user');
        $I->see('Groups');

        $I->see('Users', '#admin-menu');
        $I->dontSee('Spaces', '#admin-menu');
        $I->dontSee('Modules', '#admin-menu');
        $I->dontSee('Settings', '#admin-menu');
        $I->dontSee('Information', '#admin-menu');

        // A ManageGroups-only holder must not be able to edit the System Administrator's
        // account (e.g. take it over by changing its e-mail) - see checkUserAccess().
        $I->amOnRoute('/admin/user/edit', ['id' => 1]);
        $I->expectTo('be forbidden from editing the System Administrator account');
        $I->seeResponseCodeIs(403);
        $I->see('Forbidden');

        $I->amOnRoute('/admin/group');
        $I->dontSee('You are not permitted to access this section.');

        $I->amOnRoute('/admin/user-profile');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/authentication');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/space');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/module');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/setting');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/information');
        $I->see('You are not permitted to access this section.');
    }

    public function testCanManageSettings(FunctionalTester $I): void
    {
        $I->wantTo('ensure that see manage settings permission works');

        $I->loginUserWithoutGroupManagerPermission();

        $I->amOnRoute('/admin/setting');
        $I->expectTo('see permission denied message');
        $I->see('You are not permitted to access this section.');

        $I->setGroupPermission(3, new ManageSettings());

        $I->amOnRoute('/admin/user');
        $I->expectTo('not to see permission denied message');
        $I->dontSee('Groups');
        $I->see('Settings', '.content-card .card-title');

        $I->see('Users', '#admin-menu');
        $I->see('Spaces', '#admin-menu');
        $I->see('Modules', '#admin-menu');
        $I->see('Settings', '#admin-menu');
        $I->dontSee('Information', '#admin-menu');

        $I->amOnRoute('/admin/group');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/user-profile');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/authentication');
        $I->dontSee('You are not permitted to access this section.');

        $I->amOnRoute('/admin/space');
        $I->dontSee('You are not permitted to access this section.');
        $I->see('Settings', '.content-card .card-title');

        $I->amOnRoute('/admin/module');
        $I->expectTo('not to see permission denied message');
        $I->seeElement('.page-header');
        $I->seeElement('.data-table');

        $I->amOnRoute('/admin/setting');
        $I->dontSee('You are not permitted to access this section.');
        $I->see('General', '.content-card .card-title');
        $I->see('Appearance');
        $I->see('E-Mail summaries');
        $I->see('Notifications');
        $I->see('Advanced');
        $I->see('General');

        $I->amOnRoute('/admin/appearance/theme');
        $I->dontSee('You are not permitted to access this section.');
        $I->see('Theme', '.content-card .card-title');

        $I->amOnRoute('/notification/admin/defaults');
        $I->dontSee('You are not permitted to access this section.');
        $I->see('Notifications', '.content-card .card-title');

        $I->amOnRoute('/activity/admin/defaults');
        $I->dontSee('You are not permitted to access this section.');
        $I->see('E-Mail Summaries', '.content-card .card-title');

        $I->amOnRoute('/admin/setting/file');
        $I->dontSee('You are not permitted to access this section.');
        $I->see('Advanced', '.content-card .card-title');

        $I->amOnRoute('/admin/information');
        $I->see('You are not permitted to access this section.');
    }

    public function testCanManageModules(FunctionalTester $I): void
    {
        $I->wantTo('ensure that see manage modules permission works');

        $I->loginUserWithoutGroupManagerPermission();

        $I->amOnRoute('/admin/module');
        $I->expectTo('see permission denied message');
        $I->see('You are not permitted to access this section.');

        $I->setGroupPermission(3, new ManageModules());

        $I->amOnRoute('/admin/module');
        $I->expectTo('not to see permission denied message');
        $I->seeElement('.page-header');
        $I->seeElement('.data-table');

        $I->amOnRoute('/marketplace/browse');
        $I->see('Marketplace');
        $I->dontSeeElement('#admin-menu');

        $I->amOnRoute('/admin/user');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/user/edit', ['id' => 1]);
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/group');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/user-profile');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/authentication');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/space');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/setting');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/information');
        $I->see('You are not permitted to access this section.');
    }

    public function testCanManageSpaces(FunctionalTester $I): void
    {
        $I->wantTo('ensure that see manage spaces permission works');

        $I->loginUserWithoutGroupManagerPermission();

        $I->amOnRoute('/admin/space');
        $I->expectTo('see permission denied message');
        $I->see('You are not permitted to access this section.');

        $I->setGroupPermission(3, new ManageSpaces());

        $I->amOnRoute('/admin/space');
        $I->expectTo('see permission denied message');
        $I->dontSee('You are not permitted to access this section.');
        $I->see('Spaces', '.page-header-title');
        $I->dontSee('Users', '#admin-menu');
        $I->see('Spaces', '#admin-menu');
        $I->dontSee('Modules', '#admin-menu');
        $I->dontSee('Settings', '#admin-menu');
        $I->dontSee('Information', '#admin-menu');

        $I->amOnRoute('/space/manage', ['sguid' => '5396d499-20d6-4233-800b-c6c86e5fa34c']);
        $I->see('Settings', '.page-header-title');
        $I->see('Basic');
        $I->see('Advanced');

        $I->amOnRoute('/admin/user');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/user/edit', ['id' => 1]);
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/module');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/group');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/user-profile');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/authentication');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/setting');
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/information');
        $I->see('You are not permitted to access this section.');
    }

    public function testResetAllUsersSettingsWithoutPermissions(FunctionalTester $I): void
    {
        $I->wantTo('ensure that a user without admin permissions cannot reset the settings of all users');

        $I->loginUserWithoutGroupManagerPermission();
        $this->seeResetAllUsersSettings($I, false);
    }

    public function testResetAllUsersSettingsWithManageSettingsOnly(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the manage settings permission alone cannot reset the settings of all users');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageSettings());
        $this->seeResetAllUsersSettings($I, false);
    }

    public function testResetAllUsersSettingsWithManageUsersOnly(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the manage users permission alone cannot reset the settings of all users');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageUsers());
        $this->seeResetAllUsersSettings($I, false);
    }

    public function testResetAllUsersSettingsWithManageSettingsAndManageUsers(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the manage settings and manage users permissions together can reset the settings of all users');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageSettings());
        $I->setGroupPermission(3, new ManageUsers());
        $this->seeResetAllUsersSettings($I, true);
    }

    public function testResetAllUsersSettingsAsAdmin(FunctionalTester $I): void
    {
        $I->wantTo('ensure that a system administrator can reset the settings of all users');

        $I->amAdmin();
        $this->seeResetAllUsersSettings($I, true);
    }

    /**
     * Posts the "Reset for all users" action of the e-mail summary settings and checks whether a setting saved by
     * the system administrator was deleted. The notification settings are reset by an API action with its own tests.
     */
    private function seeResetAllUsersSettings(FunctionalTester $I, bool $allowed): void
    {
        $admin = User::findOne(['username' => 'Admin']);
        Yii::$app->getModule('activity')->settings->user($admin)->set('mailSummaryInterval', MailSummary::INTERVAL_NONE);

        $settings = [
            'activity' => 'mailSummaryInterval',
        ];

        foreach ($settings as $moduleId => $name) {
            $I->sendAjaxPostRequest(Url::toRoute('/' . $moduleId . '/admin/reset-all-users'));
            $I->seeResponseCodeIs($allowed ? 302 : 403);

            $record = [
                'module_id' => $moduleId,
                'contentcontainer_id' => $admin->contentcontainer_id,
                'name' => $name,
            ];
            if ($allowed) {
                $I->dontSeeRecord(ContentContainerSetting::class, $record);
            } else {
                $I->seeRecord(ContentContainerSetting::class, $record);
            }
        }
    }

    public function testSwitchIndividualProfilePermissionsWithManageUsersOnly(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the manage users permission alone cannot switch off individual profile permissions');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageUsers());

        $I->amOnRoute('/admin/user-permissions');
        $I->dontSee('You are not permitted to access this section.');

        $this->seeSwitchOffIndividualProfilePermissions($I, false);
    }

    public function testSwitchIndividualProfilePermissionsWithManageSettings(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the manage settings permission can switch off individual profile permissions');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageSettings());

        $I->amOnRoute('/admin/user-permissions');
        $I->see('Enable individual profile permissions');

        $this->seeSwitchOffIndividualProfilePermissions($I, true);
    }

    public function testSwitchIndividualProfilePermissionsAsAdmin(FunctionalTester $I): void
    {
        $I->wantTo('ensure that a system administrator can switch off individual profile permissions');

        $I->amAdmin();
        $this->seeSwitchOffIndividualProfilePermissions($I, true);
    }

    /**
     * Switches off the individual profile permissions, which deletes the profile permissions of all users,
     * and checks whether the setting and a profile permission of the system administrator were changed.
     */
    private function seeSwitchOffIndividualProfilePermissions(FunctionalTester $I, bool $allowed): void
    {
        $admin = User::findOne(['username' => 'Admin']);
        $admin->getPermissionManager()->setGroupState(User::USERGROUP_USER, new ViewAboutPage(), BasePermission::STATE_DENY);

        $setting = ['module_id' => 'user', 'name' => 'enableProfilePermissions', 'value' => '1'];
        $permission = ['contentcontainer_id' => $admin->contentcontainer_id, 'class' => ViewAboutPage::class];
        $I->seeRecord(Setting::class, $setting);
        $I->seeRecord(ContentContainerPermission::class, $permission);

        $I->sendAjaxPostRequest(
            Url::toRoute('/admin/user-permissions/switch-individual-profile-permissions'),
            ['isEnabled' => 'false'],
        );
        $I->seeResponseCodeIs($allowed ? 200 : 403);

        if ($allowed) {
            $I->dontSeeRecord(Setting::class, $setting);
            $I->dontSeeRecord(ContentContainerPermission::class, $permission);
        } else {
            $I->seeRecord(Setting::class, $setting);
            $I->seeRecord(ContentContainerPermission::class, $permission);
        }
    }

    public function testSpaceSettingsWithManageSpacesOnly(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the manage spaces permission alone cannot open the global space settings');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageSpaces());

        $I->amOnRoute('/admin/space/settings');
        $I->seeResponseCodeIs(403);
        $I->see('You are not permitted to access this section.');

        $I->amOnRoute('/admin/space/permissions');
        $I->seeResponseCodeIs(403);
        $I->see('You are not permitted to access this section.');
    }

    public function testSpaceSettingsWithManageSettings(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the manage settings permission can open the global space settings');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageSettings());

        $I->amOnRoute('/admin/space/settings');
        $I->seeResponseCodeIs(200);
        $I->see('Here you can define your default settings for new Spaces');

        $I->amOnRoute('/admin/space/permissions');
        $I->seeResponseCodeIs(200);
        $I->see('These options allow you to set the default permissions for all Spaces');
    }

    public function testOpenSpaceWithManageSettingsOnly(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the manage settings permission alone cannot open a space from the space administration');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageSettings());

        // Space 5 is private and User2 is not a member, an unknown id answers the same
        foreach ([5, 999] as $spaceId) {
            $I->amOnRoute('/admin/space/open', ['id' => $spaceId]);
            $I->seeResponseCodeIs(403);
        }
    }

    public function testOpenSpaceWithManageSpaces(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the manage spaces permission can open a space from the space administration');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageSpaces());

        $I->amOnRoute('/admin/space/open', ['id' => 3, 'section' => 'edit']);
        $I->seeResponseCodeIs(200);
        // The settings of the Space (its basic data)
        $I->see('Basic');
    }

    public function testOpenSpaceAsAdmin(FunctionalTester $I): void
    {
        $I->wantTo('ensure that a system administrator can open a space from the space administration');

        $I->amAdmin();

        $I->amOnRoute('/admin/space/open', ['id' => 3, 'section' => 'edit']);
        $I->seeResponseCodeIs(200);
        // The settings of the Space (its basic data)
        $I->see('Basic');
    }

}
