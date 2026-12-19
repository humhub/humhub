<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit;

use Error;
use humhub\components\listing\ListContext;
use humhub\libs\BasePermission;
use humhub\modules\admin\models\UserApprovalSearch;
use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\admin\permissions\SeeAdminInformation;
use humhub\modules\space\models\Space;
use humhub\modules\user\components\PermissionManager;
use humhub\modules\user\components\UserList;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupSpace;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class PermissionManagerTest extends HumHubDbTestCase
{
    public function testUserPermission(): void
    {
        $this->becomeUser('User1');

        // Check the current user has no the permissions by default
        $this->checkPermissions([
            [false, ManageUsers::class],
            [false, ManageGroups::class],
        ]);

        // Enable the permissions for current user
        $this->setUserPermission(ManageUsers::class);
        $this->setUserPermission(ManageGroups::class);
        $this->checkPermissions([
            [true, new ManageUsers()],
            [true, ManageUsers::class],
            [false, new ManageSettings()],
            [false, ManageSettings::class],
            [true, [new ManageSettings(), new ManageUsers()]],
            [false, [new ManageSettings(), new ManageUsers()], ['all' => true]],
            [true, [new ManageUsers(), new ManageGroups()], ['all' => true]],
            [false, [ManageSettings::class, ManageSpaces::class, SeeAdminInformation::class]],
            [false, [ManageSettings::class, ManageSpaces::class, SeeAdminInformation::class], ['all' => true]],
            [true, [ManageSettings::class, ManageUsers::class]],
            [false, [ManageSettings::class, ManageUsers::class], ['all' => true]],
            [true, [ManageUsers::class, ManageGroups::class], ['all' => true]],
        ]);
    }

    public function testPermissionManagerFollowsTheIdentity(): void
    {
        $this->becomeUser('User1');
        $this->setUserPermission(ManageUsers::class);
        $this->assertTrue(Yii::$app->user->can(ManageUsers::class));
        $this->assertSame('User1', Yii::$app->user->permissionManager->subject->username);
        $this->assertSame('User1', Yii::$app->user->getAuthClientUserService()->user->username);

        $this->becomeUser('User2');
        $this->assertSame('User2', Yii::$app->user->permissionManager->subject->username);
        $this->assertSame('User2', Yii::$app->user->getAuthClientUserService()->user->username);
        $this->assertFalse(Yii::$app->user->can(ManageUsers::class), 'not the results of the previous identity');

        Yii::$app->user->logout();
        $this->assertNull(Yii::$app->user->permissionManager->subject);
        $this->assertFalse(Yii::$app->user->can(ManageUsers::class));
    }

    public function testSubgroupPermissions(): void
    {
        $user = $this->becomeUser('User2');

        // Check the current user has no the permissions by default
        $this->checkPermissions([
            [false, ManageGroups::class],
        ]);

        [$parentGroup, $subGroup] = $this->checkParentSubGroups();

        // Link the current user only to the subgroup
        $parentGroup->removeUser($user->id);
        $subGroup->addUser($user->id);
        $this->assertUserGroups($subGroup, $parentGroup);

        // Check the user from subgroup has same permissions as parent group has
        self::setGroupPermission($parentGroup->id, ManageGroups::class);
        $this->checkPermissions([
            [true, ManageGroups::class],
        ]);
    }

    public function testParentGroupManagerPermissions(): void
    {
        $user = $this->becomeUser('User2');

        [$parentGroup, $subGroup] = $this->checkParentSubGroups();
        $defaultGroup = Group::findOne(['name' => 'Users']);
        $parentGroupSpace = $this->addDefaultSpaceToGroup($parentGroup, 1);

        // Make sure the user is a manager only of the parent group
        $this->assertUserGroups($parentGroup, $subGroup);
        $this->assertTrue($parentGroup->isManager($user));
        $this->assertFalse($subGroup->isManager($user));
        $this->assertFalse($defaultGroup->isManager($user));

        Yii::$app->getModule('user')->settings->set('auth.needApproval', 1);

        // Create an unapproved user linked to the default group "Users"
        $unapprovedDefaultGroupUser = $this->createUnapprovedUser('default_user', $defaultGroup);
        $this->assertInstanceOf(User::class, $unapprovedDefaultGroupUser);

        // Create an unapproved user linked only to the subgroup
        $unapprovedSubGroupUser = $this->createUnapprovedUser('sub_group_user', $subGroup);
        $this->assertInstanceOf(User::class, $unapprovedSubGroupUser);

        // Check the current user can manage users from the subgroup:
        $searchModel = new UserApprovalSearch();
        $dataProvider = $searchModel->search();
        $unapprovedUsers = $dataProvider->query
            ->andWhere(['user.id' => [$unapprovedSubGroupUser->id, $unapprovedDefaultGroupUser->id]]);
        // to be sure only single user is selected
        $this->assertEquals(1, $unapprovedUsers->count());
        // and the user is from the subgroup and not from the default group
        $this->assertEquals($unapprovedSubGroupUser->id, $unapprovedUsers->select('user.id')->scalar());
        // and the user has received the expected approval email notification
        $this->assertEqualsLastEmailSubject('New user needs approval');
        $this->assertEqualsLastEmailTo($user->email);

        // Make sure the user from subgroup is also added to Default Spaces of the parent group:
        $this->assertTrue($parentGroupSpace->isMember($unapprovedSubGroupUser));

        // Enable the user before searching on the People page
        $unapprovedSubGroupUser->status = User::STATUS_ENABLED;
        $unapprovedSubGroupUser->save();

        // Make sure on "People" if the parent group is selected the users from the subgroup will be shown as well
        // (but not the current user, whom the directory leaves out):
        $people = (new UserList())
            ->build(['groupId' => (string)$parentGroup->id], ListContext::forCurrentUser(UserList::PURPOSE_DIRECTORY))
            ->query()
            ->select('user.username')
            ->column();
        $this->assertEqualsCanonicalizing([$unapprovedSubGroupUser->username], $people);
    }

    public function testPermissionsIgnoreNonHumHubModules(): void
    {
        $getPermissionClasses = static fn(): array => array_map(
            static fn($permission) => $permission::class,
            (new PermissionManager())->getPermissions(),
        );
        $permissionClasses = $getPermissionClasses();
        $this->assertContains(ManageUsers::class, $permissionClasses);

        // E.g. a configured `gii` module while the `yiisoft/yii2-gii` dev dependency is not installed
        Yii::$app->setModule('notInstalled', ['class' => 'humhub\modules\notInstalled\Module']);
        // E.g. a configured subclass of it (`humhub\modules\devtools\gii\Module`): loading the class fails with an `Error`
        Yii::$app->setModule('notInstalledParent', static fn(): never => throw new Error('Class "yii\gii\Module" not found'));

        try {
            $this->assertSame($permissionClasses, $getPermissionClasses());
        } finally {
            Yii::$app->setModule('notInstalled', null);
            Yii::$app->setModule('notInstalledParent', null);
        }
    }

    private function assertUserGroups($hasGroups = [], $hasNotGroups = []): void
    {
        $userGroupIds = GroupUser::find()
            ->select('group_id')
            ->where(['user_id' => Yii::$app->user->id])
            ->column();

        if (!is_array($hasGroups)) {
            $hasGroups = [$hasGroups];
        }
        foreach ($hasGroups as $hasGroup) {
            $this->assertContains($hasGroup->id, $userGroupIds);
        }

        if (!is_array($hasNotGroups)) {
            $hasNotGroups = [$hasNotGroups];
        }
        foreach ($hasNotGroups as $hasNotGroup) {
            $this->assertNotContains($hasNotGroup->id, $userGroupIds);
        }
    }

    /**
     * @return Group[]
     */
    private function checkParentSubGroups(): array
    {
        $parentGroup = Group::findOne(['name' => 'Moderators']);
        $subGroup = Group::findOne(['name' => 'Editors']);
        $this->assertEquals($parentGroup->id, $subGroup->parent_group_id);

        return [$parentGroup, $subGroup];
    }

    private function checkPermissions(array $tests): void
    {
        foreach ($tests as $test) {
            $this->assertEquals($test[0], Yii::$app->user->can($test[1], $test[2] ?? []));
        }
    }

    private function setUserPermission(string $permission, $state = BasePermission::STATE_ALLOW): void
    {
        $user = Yii::$app->user;
        if ($user->isGuest) {
            return;
        }

        $groupId = $user->identity->getGroups()->select('id')->scalar();
        if ($groupId) {
            self::setGroupPermission($groupId, $permission, $state);
        }
    }

    private function createUnapprovedUser(string $username, Group $group): ?User
    {
        $user = new User();
        $user->username = $username;
        $user->email = $username . '@example.com';
        $user->status = User::STATUS_NEED_APPROVAL;
        $user->registrationGroupId = $group->id;
        if (!$user->save()) {
            return null;
        }

        $group->addUser($user);

        return $user;
    }

    private function addDefaultSpaceToGroup(Group $group, int $spaceId): Space
    {
        $space = Space::findOne(['id' => $spaceId]);
        $this->assertInstanceOf(Space::class, $space);

        if ($group->getGroupSpaces()->andWhere(['space_id' => $space->id])->exists()) {
            return $space;
        }

        $groupSpace = new GroupSpace();
        $groupSpace->group_id = $group->id;
        $groupSpace->space_id = $space->id;
        $this->assertTrue($groupSpace->save());

        return $space;
    }
}
