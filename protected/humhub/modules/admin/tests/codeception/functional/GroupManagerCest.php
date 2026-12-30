<?php

use admin\FunctionalTester;
use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\space\permissions\CreatePrivateSpace;
use humhub\modules\space\permissions\CreatePublicSpace;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\ProfileField;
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

    public function testCannotDeleteManagedGroups(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the group manager cannot delete the groups he manages');

        $I->amUser2();

        foreach (['Moderators', 'Editors'] as $groupName) {
            $group = Group::findOne(['name' => $groupName]);
            $I->sendAjaxPostRequest(Url::toRoute(['/admin/group/delete', 'id' => $group->id]));
            $I->seeResponseCodeIs(403);
            $I->seeRecord(Group::class, ['id' => $group->id]);
        }

        $I->amGoingTo('delete a group with the manage groups permission');
        $I->setGroupPermission($group->parent_group_id, new ManageGroups());
        $I->sendAjaxPostRequest(Url::toRoute(['/admin/group/delete', 'id' => $group->id]));
        $I->dontSeeRecord(Group::class, ['id' => $group->id]);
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

    public function testMemberSearchListsOnlyVisibleUsers(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the member searches of the group manager list only users visible to him');

        User::findOne(['username' => 'User3'])->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);
        $group = Group::findOne(['name' => 'Moderators']);

        $I->amUser2();

        foreach (['/admin/group/new-member-search', '/admin/group/admin-user-search'] as $route) {
            $I->amOnRoute($route, ['keyword' => '', 'id' => $group->id]);
            $I->seeResponseCodeIs(200);
            $I->seeInSource(User::findOne(['username' => 'User1'])->guid);

            foreach (['DisabledUser', 'UnapprovedNoGroup', 'User3'] as $username) {
                $I->dontSeeInSource(User::findOne(['username' => $username])->guid);
            }
        }
    }

    public function testManageGroupsCannotLinkToGroupWithPermissionNotHeld(FunctionalTester $I): void
    {
        $I->wantTo('ensure that a manage groups holder cannot link himself to a group granting an admin permission he does not hold');

        // User2 is a member of "Moderators" only, which gets Manage Groups; "Users" gets Manage Settings
        $user = $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageGroups());
        $I->setGroupPermission(2, new ManageSettings());
        $adminGroupId = Group::getAdminGroupId();

        $I->amOnRoute('/admin/setting/basic');
        $I->seeResponseCodeIs(403);

        $I->amGoingTo('add myself to the group with the manage settings permission');
        $I->sendAjaxPostRequest(Url::toRoute('/admin/group/add-members'), [
            'AddGroupMemberForm' => ['groupId' => 2, 'userGuids' => [$user->guid]],
        ]);
        $I->seeResponseCodeIs(403);
        $I->dontSeeRecord(GroupUser::class, ['group_id' => 2, 'user_id' => $user->id]);

        $I->amGoingTo('add myself to the group with the manage settings permission via the user edit form');
        $I->sendAjaxPostRequest(Url::toRoute(['/admin/user/edit', 'id' => $user->id]), [
            'save' => 'Save',
            'UserEditForm' => ['groupSelection' => [2, 3, 4]],
        ]);
        $I->seeRecord(GroupUser::class, ['group_id' => 4, 'user_id' => $user->id]);
        $I->dontSeeRecord(GroupUser::class, ['group_id' => 2, 'user_id' => $user->id]);

        $I->amGoingTo('make my group a subgroup of a group with an admin permission I do not hold');
        foreach ([[2], [$adminGroupId], [$adminGroupId . 'x'], (string)$adminGroupId] as $parent) {
            $I->sendAjaxPostRequest(Url::toRoute(['/admin/group/edit', 'id' => 3]), [
                'EditGroupForm' => ['name' => 'Moderators', 'type' => 'subgroup', 'parent' => $parent],
            ]);
            $I->seeResponseCodeIs(200);
            $I->seeRecord(Group::class, ['id' => 3, 'parent_group_id' => null]);
        }

        $I->amGoingTo('create a subgroup of the administrator group');
        $I->sendAjaxPostRequest(Url::toRoute('/admin/group/edit'), [
            'EditGroupForm' => ['name' => 'Escalation', 'type' => 'subgroup', 'parent' => [$adminGroupId]],
        ]);
        $I->dontSeeRecord(Group::class, ['name' => 'Escalation']);

        $I->amGoingTo('make groups I cannot manage subgroups of my group');
        $I->sendAjaxPostRequest(Url::toRoute(['/admin/group/edit', 'id' => 3]), [
            'EditGroupForm' => ['name' => 'Moderators', 'type' => 'normal', 'subgroups' => [4, $adminGroupId]],
        ]);
        $I->seeRecord(Group::class, ['id' => $adminGroupId, 'parent_group_id' => null]);

        $I->amGoingTo('make my group a subgroup of the group with the manage settings permission from there');
        $I->sendAjaxPostRequest(Url::toRoute(['/admin/group/edit', 'id' => 2]), [
            'EditGroupForm' => ['name' => 'Users', 'type' => 'normal', 'subgroups' => [3]],
        ]);
        $I->seeResponseCodeIs(403);
        $I->seeRecord(Group::class, ['id' => 3, 'parent_group_id' => null]);

        $I->amOnRoute('/admin/setting/basic');
        $I->seeResponseCodeIs(403);

        $I->amGoingTo('create a subgroup of my own group');
        $I->sendAjaxPostRequest(Url::toRoute('/admin/group/edit'), [
            'EditGroupForm' => ['name' => 'Own subgroup', 'type' => 'subgroup', 'parent' => [3]],
        ]);
        $I->seeRecord(Group::class, ['name' => 'Own subgroup', 'parent_group_id' => 3]);
    }

    public function testManageGroupsCanManageGroupWithSpaceCreationPermissions(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the space creation permissions do not keep a manage groups holder from managing a group');

        // User2 is a member of "Moderators" only, which gets Manage Groups but may not create spaces; "Users" may
        $user = $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageGroups());
        $I->setGroupPermission(3, new CreatePublicSpace(), 0);
        $I->setGroupPermission(3, new CreatePrivateSpace(), 0);
        $I->setGroupPermission(2, new CreatePublicSpace());
        $I->setGroupPermission(2, new CreatePrivateSpace());

        $I->amOnRoute('/admin/group/edit', ['id' => 2]);
        $I->seeResponseCodeIs(200);

        $I->sendAjaxPostRequest(Url::toRoute('/admin/group/add-members'), [
            'AddGroupMemberForm' => ['groupId' => 2, 'userGuids' => [$user->guid]],
        ]);
        $I->seeRecord(GroupUser::class, ['group_id' => 2, 'user_id' => $user->id]);
    }
}
