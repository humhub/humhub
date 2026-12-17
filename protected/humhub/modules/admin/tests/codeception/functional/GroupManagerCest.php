<?php

use admin\FunctionalTester;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use yii\helpers\Url;

class GroupManagerCest
{
    public function testCanApproveUsersOnlyFromManagerGroup(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the group manager can approve users only from the manager group');

        $I->amUser2();

        $I->amOnRoute('/admin/user');
        $I->expectTo('redirect to pending user approvals page');
        $I->see('Pending approvals', '.content-card .card-title');
        $I->see('Pending approvals', '.nav-pills');
        $I->dontSee('Overview', '.nav-pills');
        $I->dontSee('Settings', '.nav-pills');
        $I->dontSee('Profiles', '.nav-pills');
        $I->dontSee('People', '.nav-pills');
        $I->dontSee('Add new user');

        $unapprovedGroupUser = User::findOne(['username' => 'UnapprovedUser']);
        $unapprovedNoGroupUser = User::findOne(['username' => 'UnapprovedNoGroup']);
        // The rows of the table (AdminApprovalApiCest)
        $I->seeElement('.data-table');
        // Group manager has only permissions to approve/send message/decline
        // The dialogs of the approval table
        $I->sendAjaxGetRequest(Url::to(['/admin/approval/send-message', 'id' => $unapprovedGroupUser->id]));
        $I->seeInSource('Send a message to ' . $unapprovedGroupUser->displayName);
        $I->sendAjaxGetRequest(Url::to(['/admin/approval/approve', 'id' => $unapprovedGroupUser->id]));
        $I->seeInSource('Accept user: ' . $unapprovedGroupUser->displayName);
        $I->sendAjaxGetRequest(Url::to(['/admin/approval/decline', 'id' => $unapprovedGroupUser->id]));
        $I->seeInSource('Decline &amp; delete user: ' . $unapprovedGroupUser->displayName);
        // But cannot edit the user
        $I->amOnRoute('/admin/user/edit', ['id' => $unapprovedGroupUser->id]);
        $I->seeResponseCodeIs(403);
        $I->see('You are not permitted to access this section.');


        $I->sendAjaxGetRequest(Url::to(['/admin/approval/send-message', 'id' => $unapprovedNoGroupUser->id]));
        $I->dontSeeInSource('Send a message to ' . $unapprovedNoGroupUser->displayName);
        $I->seeResponseCodeIs(404);
        $I->see('User not found!');
    }

    public function testAdminGroupManagerApprovalMenuVisibility(FunctionalTester $I): void
    {
        $I->amAdmin();
        $admin = Yii::$app->user->getIdentity();
        $group = Group::findOne(['name' => 'Moderators']);
        Assert::assertTrue($group->addUser($admin, true));

        $I->amOnRoute('/admin/user');
        $I->see('Pending approvals', '.nav-pills');

        User::updateAll(['status' => User::STATUS_ENABLED], ['status' => User::STATUS_NEED_APPROVAL]);

        $I->amOnRoute('/admin/user');
        $I->dontSee('Pending approvals', '.nav-pills');
    }

    public function testGroupManagerCanAccessEmptyApprovalMenu(FunctionalTester $I): void
    {
        $I->amUser2();

        User::updateAll(['status' => User::STATUS_ENABLED], ['status' => User::STATUS_NEED_APPROVAL]);

        $I->amOnRoute('/admin/user');
        $I->see('Pending approvals', '.nav-pills');
    }

    public function testCanManageGroups(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the group manager can manage only groups(and subgroups) where he is a manager');

        $I->amUser2();
        $group = Group::findOne(['name' => 'Moderators']);

        $I->amOnRoute('/admin/group');
        $I->see('Groups', '.content-card .card-title');
        // The rows come from GET /api/v2/admin/group, see AdminGroupApiCest
        $I->seeElement('.data-table');

        $I->amOnRoute('/admin/group/edit', ['id' => $group->id]);
        $I->see('Manage group: ' . $group->name);
        $I->see('Settings', '.nav-pills-secondary');
        $I->dontSee('Permissions', '.nav-pills-secondary');
        $I->see('Members', '.nav-pills-secondary');

        $I->see('Name', 'form');
        $I->seeElement('[name="EditGroupForm[name]"][readonly]');
        $I->see('Description', 'form');
        $I->seeElement('[name="EditGroupForm[description]"][readonly]');
        $I->see('Default Space(s)', 'form');
        $I->seeElement('[name="EditGroupForm[defaultSpaceGuid][]"]');
        $I->see('Update Space memberships also for existing members.', 'form');
        $I->seeElement('[name="EditGroupForm[updateSpaceMemberships]"]');
        $I->see('Group Manager(s)', 'form');
        $I->seeElement('[name="EditGroupForm[managerGuids][]"][disabled]');
        $I->dontSee('Group Type', 'form');
        $I->dontSee('Enable Notifications', 'form');
        $I->dontSee('Show At Registration', 'form');
        $I->dontSee('Visible', 'form');
        $I->dontSee('Sort order', 'form');
        $I->dontSee('Default Group', 'form');

        $I->amOnRoute('/admin/group/manage-group-users', ['id' => $group->id]);
        $I->see('Manage group: ' . $group->name);
        $I->seeElement('.data-table');
    }

    public function testUpdateSpaceMembershipsOnlyOfAdministeredDefaultSpaces(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the group manager updates the memberships only of default spaces he administers');

        // Default spaces of "Moderators" are Space 1 and Space 2, User2 becomes admin of Space 2 only
        $group = Group::findOne(['name' => 'Moderators']);
        $foreignSpace = Space::findOne(['id' => 1]);
        $ownSpace = Space::findOne(['id' => 2]);
        $ownSpace->addMember(User::findOne(['username' => 'User2'])->id, 1, true, Space::USERGROUP_ADMIN);

        // A group member who is not (or no longer) a member of the default spaces
        $member = User::findOne(['username' => 'User3']);
        Yii::$app->db->createCommand()->insert(GroupUser::tableName(), [
            'group_id' => $group->id,
            'user_id' => $member->id,
        ])->execute();

        $I->amUser2();
        $I->sendAjaxPostRequest(Url::toRoute(['/admin/group/edit', 'id' => $group->id]), [
            'EditGroupForm' => [
                'defaultSpaceGuid' => [$foreignSpace->guid, $ownSpace->guid],
                'updateSpaceMemberships' => 1,
            ],
        ]);
        $I->seeRecord(Membership::class, ['space_id' => $ownSpace->id, 'user_id' => $member->id]);
        $I->dontSeeRecord(Membership::class, ['space_id' => $foreignSpace->id, 'user_id' => $member->id]);
    }

    public function testMemberSearchIsRestrictedToManagedGroups(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the group manager can search members only in groups he manages');

        $I->amUser2();
        $managedGroup = Group::findOne(['name' => 'Moderators']);
        $adminGroup = Group::findOne(['is_admin_group' => 1]);

        foreach (['/admin/group/new-member-search', '/admin/group/admin-user-search'] as $route) {
            $I->amOnRoute($route, ['keyword' => 'a', 'id' => $managedGroup->id]);
            $I->seeResponseCodeIs(200);

            $I->amOnRoute($route, ['keyword' => 'a', 'id' => $adminGroup->id]);
            $I->seeResponseCodeIs(403);

            $I->amOnRoute($route, ['keyword' => 'a', 'id' => 999999]);
            $I->seeResponseCodeIs(404);
        }
    }
}
