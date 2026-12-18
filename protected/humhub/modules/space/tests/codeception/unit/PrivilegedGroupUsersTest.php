<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\space;

use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class PrivilegedGroupUsersTest extends HumHubDbTestCase
{
    public function testRoleHolders(): void
    {
        $this->becomeUser('User3');

        // Space 4: owner Admin (also admin), admin User1
        $groups = Space::findOne(['id' => 4])->getPrivilegedGroupUsers();
        $this->assertSame([1], $this->getUserIds($groups, Space::USERGROUP_OWNER));
        $this->assertSame([2], $this->getUserIds($groups, Space::USERGROUP_ADMIN));

        // Space 3: owner Admin (also admin), moderator User2
        $groups = Space::findOne(['id' => 3])->getPrivilegedGroupUsers();
        $this->assertSame([1], $this->getUserIds($groups, Space::USERGROUP_OWNER));
        $this->assertSame([], $this->getUserIds($groups, Space::USERGROUP_ADMIN));
        $this->assertSame([3], $this->getUserIds($groups, Space::USERGROUP_MODERATOR));
    }

    public function testInvisibleRoleHoldersAreHiddenFromUsers(): void
    {
        $space = Space::findOne(['id' => 3]);
        User::findOne(['id' => 1])->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);
        User::findOne(['id' => 3])->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);

        $this->becomeUser('User3');
        $groups = $space->getPrivilegedGroupUsers();
        $this->assertSame([], $this->getUserIds($groups, Space::USERGROUP_OWNER));
        $this->assertSame([], $this->getUserIds($groups, Space::USERGROUP_MODERATOR));

        $this->becomeUser('User2');
        $this->assertSame([3], $this->getUserIds($space->getPrivilegedGroupUsers(), Space::USERGROUP_MODERATOR));

        // Admin has the Manage Users permission
        $this->becomeUser('Admin');
        $groups = $space->getPrivilegedGroupUsers();
        $this->assertSame([1], $this->getUserIds($groups, Space::USERGROUP_OWNER));
        $this->assertSame([3], $this->getUserIds($groups, Space::USERGROUP_MODERATOR));
    }

    public function testRoleHoldersVisibleToRegisteredUsersOnlyAreHiddenFromGuests(): void
    {
        $space = Space::findOne(['id' => 3]);
        $this->allowGuestAccess();
        $this->logout();

        $groups = $space->getPrivilegedGroupUsers();
        $this->assertSame([], $this->getUserIds($groups, Space::USERGROUP_OWNER));
        $this->assertSame([], $this->getUserIds($groups, Space::USERGROUP_MODERATOR));

        User::findOne(['id' => 1])->updateAttributes(['visibility' => User::VISIBILITY_ALL]);
        User::findOne(['id' => 3])->updateAttributes(['visibility' => User::VISIBILITY_ALL]);

        $groups = $space->getPrivilegedGroupUsers();
        $this->assertSame([1], $this->getUserIds($groups, Space::USERGROUP_OWNER));
        $this->assertSame([3], $this->getUserIds($groups, Space::USERGROUP_MODERATOR));
    }

    public function testRoleHoldersMustBeMembers(): void
    {
        $this->becomeUser('User3');

        Membership::updateAll(
            ['group_id' => Space::USERGROUP_MODERATOR, 'status' => Membership::STATUS_INVITED],
            ['space_id' => 3, 'user_id' => 2],
        );

        $groups = Space::findOne(['id' => 3])->getPrivilegedGroupUsers();
        $this->assertSame([3], $this->getUserIds($groups, Space::USERGROUP_MODERATOR));
    }

    private function getUserIds(array $groups, string $group): array
    {
        return array_map(fn(User $user) => $user->id, $groups[$group] ?? []);
    }
}
