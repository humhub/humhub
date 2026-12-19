<?php

declare(strict_types=1);

namespace tests\codeception\unit;

use humhub\components\listing\ListContext;
use humhub\libs\BasePermission;
use humhub\modules\admin\components\AdminApprovalList;
use humhub\modules\admin\models\forms\ApproveUserForm;
use humhub\modules\admin\models\UserApprovalSearch;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\web\NotFoundHttpException;

class ApprovalTest extends HumHubDbTestCase
{
    /**
     * Tests user approval for 1 user without group assignment and one user with group assignment.
     */
    public function testAdminApproval(): void
    {
        $this->becomeUser('Admin');

        $this->assertApprovalSearch(2);
    }

    /**
     * Tests user approval group manager.
     */
    public function testManagerApproval(): void
    {
        $this->becomeUser('User2');

        $this->assertApprovalSearch(1);
    }

    /**
     * Tests user approval for non group manager.
     */
    public function testNonManagerApproval(): void
    {
        $this->becomeUser('User1');

        $this->assertApprovalSearch(0);
    }

    public function testApprovalWithGroupManagerInheritance(): void
    {
        $groupA = $this->createUserGroup('Parent Group A');
        $subGroupA1 = $this->createUserGroup('Sub Group A-1', $groupA);
        $subGroupA2 = $this->createUserGroup('Sub Group A-2', $groupA);

        $this->createUser('user_parent_manager', $groupA, true);
        $this->createUser('user_parent_user', $groupA, false, User::STATUS_NEED_APPROVAL);
        $this->createUser('user_sub_a1', $subGroupA1, false, User::STATUS_NEED_APPROVAL);
        $this->createUser('user_sub_a2', $subGroupA2, false, User::STATUS_NEED_APPROVAL);

        // User can manage users from subgroup when Group Manager Inheritance is enabled
        $this->becomeUser('user_parent_manager');
        $this->assertApprovalSearch(3);

        // Disable the Group Manager Inheritance to be sure only users from the parent group are manageable
        Yii::$app->getModule('admin')->groupManagerInheritance = false;
        $this->assertApprovalSearch(1);
    }

    public function testSystemAdminIsOnlyAdministrableBySystemAdmins(): void
    {
        // An unapproved account in the Administrators group, also a member of the group managed by User2
        $unapprovedAdmin = $this->createUser('unapproved_admin', Group::getAdminGroup(), false, User::STATUS_NEED_APPROVAL);
        $this->assertTrue(Group::findOne(['name' => 'Moderators'])->addUser($unapprovedAdmin));

        $this->becomeUser('User2');
        $this->assertApprovalSearch(1);
        $this->assertEquals(1, UserApprovalSearch::getUserApprovalCount());
        $this->assertApproveUserFormNotFound($unapprovedAdmin);

        // A user with the Manage Users permission only
        Yii::$app->user->permissionManager->setGroupState(Group::findOne(['name' => 'Users'])->id, ManageUsers::class, BasePermission::STATE_ALLOW);
        $this->becomeUser('User1');
        $this->assertApprovalSearch(2);
        $this->assertEquals(2, UserApprovalSearch::getUserApprovalCount());
        $this->assertApproveUserFormNotFound($unapprovedAdmin);

        $this->becomeUser('Admin');
        $this->assertApprovalSearch(3);
        $this->assertEquals($unapprovedAdmin->id, (new ApproveUserForm($unapprovedAdmin->id))->user->id);
    }

    private function assertApproveUserFormNotFound(User $user): void
    {
        try {
            new ApproveUserForm($user->id);
            $this->fail('The user must not be administrable.');
        } catch (NotFoundHttpException) {
        }
    }

    private function assertApprovalSearch(int $numUsers): void
    {
        $approvalSearch = new UserApprovalSearch();
        $this->assertCount($numUsers, $approvalSearch->search()->getModels());

        // The list of the approval API (list and bulk actions)
        $this->assertSame($numUsers, (int)(new AdminApprovalList())->build([], ListContext::forCurrentUser())->query()->count());
    }

    private function createUserGroup(string $name, ?Group $parentGroup = null): Group
    {
        $group = new Group([
            'name' => $name,
            'parent_group_id' => $parentGroup?->id,
        ]);
        $this->assertTrue($group->save());

        return $group;
    }

    private function createUser(string $username, ?Group $group = null, bool $isGroupManager = false, int $status = User::STATUS_ENABLED): User
    {
        $user = new User([
            'username' => $username,
            'email' => $username . '@example.com',
            'status' => $status,
        ]);
        $this->assertTrue($user->save());
        if ($group instanceof Group) {
            $this->assertTrue($group->addUser($user, $isGroupManager));
        }

        return $user;
    }
}
