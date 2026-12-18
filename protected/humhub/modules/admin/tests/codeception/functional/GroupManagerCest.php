<?php

use admin\FunctionalTester;
use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\space\permissions\CreatePrivateSpace;
use humhub\modules\space\permissions\CreatePublicSpace;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\User;
use yii\helpers\Url;

class GroupManagerCest
{
    public function testCanApproveUsersOnlyFromManagerGroup(FunctionalTester $I)
    {
        $I->wantTo('ensure that the group manager can approve users only from the manager group');

        $I->amUser2();

        $I->amOnRoute('/admin/user');
        $I->expectTo('redirect to pending user approvals page');
        $I->see('Pending user approvals');
        $I->see('Pending approvals', '.tab-menu');
        $I->dontSee('Overview', '.tab-menu');
        $I->dontSee('Settings', '.tab-menu');
        $I->dontSee('Profiles', '.tab-menu');
        $I->dontSee('People', '.tab-menu');
        $I->dontSee('Add new user');

        $unapprovedGroupUser = User::findOne(['username' => 'UnapprovedUser']);
        $I->see($unapprovedGroupUser->displayName);
        $I->see($unapprovedGroupUser->email);
        // Group manager has only permissions to approve/send message/decline
        $I->amOnRoute('/admin/approval/send-message', ['id' => $unapprovedGroupUser->id]);
        $I->see('Send a message to ' . $unapprovedGroupUser->displayName);
        $I->amOnRoute('/admin/approval/approve', ['id' => $unapprovedGroupUser->id]);
        $I->see('Accept user: ' . $unapprovedGroupUser->displayName);
        $I->amOnRoute('/admin/approval/decline', ['id' => $unapprovedGroupUser->id]);
        $I->see('Decline & delete user: ' . $unapprovedGroupUser->displayName);
        // But cannot edit the user
        $I->amOnRoute('/admin/user/edit', ['id' => $unapprovedGroupUser->id]);
        $I->seeResponseCodeIs(403);
        $I->see('You are not permitted to access this section.');

        $unapprovedNoGroupUser = User::findOne(['username' => 'UnapprovedNoGroup']);
        $I->dontSee($unapprovedNoGroupUser->displayName);
        $I->dontSee($unapprovedNoGroupUser->email);

        $I->amOnRoute('/admin/approval/send-message', ['id' => $unapprovedNoGroupUser->id]);
        $I->dontSee('Send a message to ' . $unapprovedNoGroupUser->displayName);
        $I->seeResponseCodeIs(404);
        $I->see('User not found!');
    }

    public function testApprovalColumnsAreLimitedToRegistrationFields(FunctionalTester $I)
    {
        $I->wantTo('ensure that the group manager can show only registration fields as approval columns');

        $unapprovedUser = User::findOne(['username' => 'UnapprovedUser']);
        $unapprovedUser->profile->updateAttributes(['mobile' => 'HIDDEN-4711', 'url' => 'REGISTRATION-0815']);
        $hiddenField = ProfileField::findOne(['internal_name' => 'mobile']);
        $registrationField = ProfileField::findOne(['internal_name' => 'url']);
        $registrationField->updateAttributes(['show_at_registration' => 1]);

        $I->amUser2();
        $I->sendAjaxPostRequest(Url::toRoute('/admin/approval'), [
            'screenProfileFieldsId' => [$hiddenField->id, $registrationField->id],
        ]);
        $I->see($unapprovedUser->displayName);
        $I->see('REGISTRATION-0815');
        $I->dontSee('HIDDEN-4711');

        $I->amGoingTo('reload the page with the stored column selection');
        $I->amOnRoute('/admin/approval');
        $I->see('REGISTRATION-0815');
        $I->dontSee('HIDDEN-4711');
    }

    public function testCanManageGroups(FunctionalTester $I)
    {
        $I->wantTo('ensure that the group manager can manage only groups(and subgroups) where he is a manager');

        $I->amUser2();
        $group = Group::findOne(['name' => 'Moderators']);

        $I->amOnRoute('/admin/group');
        $I->see('Manage groups');
        $I->see('Moderators', '.table');
        $I->see('Editors', '.table'); // Subgroup can be managed too
        $I->dontSee('Administrator', '.table');
        $I->dontSee('Users', '.table');

        $I->amOnRoute('/admin/group/edit', ['id' => $group->id]);
        $I->see('Manage group: ' . $group->name);
        $I->see('Settings', '.tab-sub-menu');
        $I->dontSee('Permissions', '.tab-sub-menu');
        $I->see('Members', '.tab-sub-menu');

        $I->see('Name', 'form');
        $I->seeElement('[name="EditGroupForm[name]"][readonly]');
        $I->see('Description', 'form');
        $I->seeElement('[name="EditGroupForm[description]"][readonly]');
        $I->see('Default Space(s)', 'form');
        $I->seeElement('[name="EditGroupForm[defaultSpaceGuid][]"]');
        $I->see('Update Space memberships also for existing members.', 'form');
        $I->seeElement('[name="EditGroupForm[updateSpaceMemberships]"]');
        $I->see('Group Manager(s)', 'form');
        $I->seeElement('[name="EditGroupForm[managerGuids][]"][data-disabled]');
        $I->dontSee('Group Type', 'form');
        $I->dontSee('Enable Notifications', 'form');
        $I->dontSee('Show At Registration', 'form');
        $I->dontSee('Visible', 'form');
        $I->dontSee('Sort order', 'form');
        $I->dontSee('Default Group', 'form');

        $I->amOnRoute('/admin/group/manage-group-users', ['id' => $group->id]);
        $I->see('Manage group: ' . $group->name);
        $I->sendAjaxPostRequest(Url::toRoute('/admin/group/edit-manager-role'), [
            'id' => $group->id,
            'userId' => User::findOne(['username' => 'UnapprovedUser'])->id,
            'value' => 1,
        ]);
        $I->seeResponseCodeIs(403);
    }

    public function testCannotDeleteManagedGroups(FunctionalTester $I)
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

    public function testCannotRemoveMemberFromHisOnlyGroup(FunctionalTester $I)
    {
        $I->wantTo('ensure that the group manager cannot remove a member from his only group');

        $I->amUser2();
        $group = Group::findOne(['name' => 'Moderators']);
        $member = User::findOne(['username' => 'UnapprovedUser']);

        $I->sendAjaxPostRequest(Url::toRoute(['/admin/group/remove-group-user', 'id' => $group->id, 'userId' => $member->id]));
        $I->seeResponseCodeIs(200);
        $I->seeRecord(GroupUser::class, ['group_id' => $group->id, 'user_id' => $member->id]);

        $I->amGoingTo('count the groups of another user along with the member');
        $I->sendAjaxPostRequest(Url::toRoute(['/admin/group/remove-group-user', 'id' => $group->id, 'userId' => [$member->id, 1]]));
        $I->seeResponseCodeIs(400);
        $I->seeRecord(GroupUser::class, ['group_id' => $group->id, 'user_id' => $member->id]);
    }

    public function testMemberSearchIsRestrictedToManagedGroups(FunctionalTester $I)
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

    public function testMemberSearchListsOnlyVisibleUsers(FunctionalTester $I)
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

    public function testManageGroupsCannotLinkToGroupWithPermissionNotHeld(FunctionalTester $I)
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

    public function testManageGroupsCanManageGroupWithSpaceCreationPermissions(FunctionalTester $I)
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
