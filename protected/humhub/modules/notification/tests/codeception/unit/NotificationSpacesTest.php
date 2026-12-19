<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\tests\codeception\unit;

use humhub\modules\content\models\ContentContainerBlockedUsers;
use humhub\modules\notification\services\NotificationSpaceService;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Follow;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class NotificationSpacesTest extends HumHubDbTestCase
{
    public function testSetSpacesFollowsOnlyVisibleSpaces(): void
    {
        // User2 is no member of Space 2 (visible for all) and the private Space 5
        $user = $this->becomeUser('User2');

        (new NotificationSpaceService())->setSpaces([Space::findOne(['id' => 2])->guid, Space::findOne(['id' => 5])->guid], $user);

        $this->assertEquals([2], $this->getFollowedSpaceIds($user->id));
    }

    public function testSetSpacesFollowsNoBlockedSpaces(): void
    {
        // Space 2 is visible for all, User2 is no member and blocked there by its admin
        $this->becomeUser('Admin');
        $space = Space::findOne(['id' => 2]);
        $user = User::findOne(['username' => 'User2']);
        ContentContainerBlockedUsers::updateByContainer($space, [$user->guid]);
        $this->assertTrue($space->isBlockedForUser($user));

        $this->becomeUser('User2');

        (new NotificationSpaceService())->setSpaces([$space->guid], $user);

        $this->assertEquals([], $this->getFollowedSpaceIds($user->id));
    }

    private function getFollowedSpaceIds(int $userId): array
    {
        $ids = array_map('intval', Follow::find()
            ->select('object_id')
            ->where(['user_id' => $userId, 'object_model' => Space::class])
            ->column());
        sort($ids);

        return $ids;
    }
}
