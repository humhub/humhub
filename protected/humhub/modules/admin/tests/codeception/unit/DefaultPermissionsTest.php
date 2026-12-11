<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\admin;

use humhub\libs\BasePermission;
use humhub\modules\content\components\ContentContainerDefaultPermissionManager;
use humhub\modules\like\permissions\CanLike;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class DefaultPermissionsTest extends HumHubDbTestCase
{
    public function testSetDefaultSpacePermission(): void
    {
        $this->becomeUser('Admin');

        $space = new Space();
        $space->name = 'Test Space';
        $space->save();
        $this->assertFalse($space->isNewRecord);

        $testGroupId = $space::USERGROUP_USER;
        $testState = BasePermission::STATE_DENY;
        $testPermission = new CanLike();

        $defaultPermissionManager = new ContentContainerDefaultPermissionManager([
            'contentContainerClass' => $space::class,
        ]);
        $defaultPermission = $defaultPermissionManager->getById($testPermission::class, $testPermission->getModuleId());
        $this->assertInstanceOf(\humhub\libs\BasePermission::class, $defaultPermission);
        $defaultPermissionManager->setGroupState($testGroupId, $defaultPermission, $testState);

        $spacePermissionManager = $space->getPermissionManager();
        $spacePermission = $spacePermissionManager->getById($testPermission::class, $testPermission->getModuleId());
        $this->assertInstanceOf(\humhub\libs\BasePermission::class, $spacePermission);

        $this->assertEquals($spacePermissionManager->getSingleGroupDefaultState($testGroupId, $spacePermission), $testState);
    }

    public function testSetDefaultUserPermission(): void
    {
        $this->becomeUser('Admin');

        $user = new User();
        $user->username = 'test_user';
        $user->email = 'test@user.mail';
        $user->save();
        $this->assertFalse($user->isNewRecord);

        $testGroupId = $user::USERGROUP_USER;
        $testState = BasePermission::STATE_ALLOW;
        $testPermission = new CanLike();

        $defaultPermissionManager = new ContentContainerDefaultPermissionManager([
            'contentContainerClass' => $user::class,
        ]);
        $defaultPermission = $defaultPermissionManager->getById($testPermission::class, $testPermission->getModuleId());
        $this->assertInstanceOf(\humhub\libs\BasePermission::class, $defaultPermission);
        $defaultPermissionManager->setGroupState($testGroupId, $defaultPermission, $testState);

        $userPermissionManager = $user->getPermissionManager();
        $userPermission = $userPermissionManager->getById($testPermission::class, $testPermission->getModuleId());
        $this->assertInstanceOf(\humhub\libs\BasePermission::class, $userPermission);

        $this->assertEquals($userPermissionManager->getSingleGroupDefaultState($testGroupId, $userPermission), $testState);
    }
}
