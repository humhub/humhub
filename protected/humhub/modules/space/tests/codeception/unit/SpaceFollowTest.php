<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\space;

use Yii;
use tests\codeception\_support\HumHubDbTestCase;
use Codeception\Specify;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Follow;

class SpaceFollowTest extends HumHubDbTestCase
{
    use Specify;

    public function testSpaceFollow()
    {
        $this->becomeUser('User1');
        $userId = Yii::$app->user->id;
        $spaceId = 4;

        // Follow Space $spaceId
        $space = Space::findOne(['id' => $spaceId]);
        $space->removeMember(Yii::$app->user->id);

        $space->follow(null, false);

        // Check if follow record was saved
        $follow = Follow::findOne(['object_model' => Space::class, 'object_id' => $space->id, 'user_id' => $userId]);
        $this->assertInstanceOf(Follow::class, $follow);
        $this->assertFalse(boolval($follow->send_notifications));

        // Get all spaces this user follows and check if the new space is included
        $spaces = Follow::getFollowedSpacesQuery(Yii::$app->user->getIdentity())->all();
        $this->assertCount(1, $spaces);
        $this->assertEquals($spaces[0]->id, $space->id);

        // Get all followers of Space 2 and check if the user is included
        $followers = Follow::getFollowersQuery($space)->all();
        $this->assertCount(1, $followers);

        if ($followers[0]->id == $userId) {
            $this->assertTrue(true);
        } elseif ($followers[1]->id == $userId) {
            $this->assertTrue(true);
        } else {
            $this->assertTrue(false, 'User not in follower list.');
        }
    }

    public function testFollowedSpacesAreOnlyVisibleSpaces(): void
    {
        // User2 is no member of Space 2 (visible for all) and the private Space 5
        $user = $this->becomeUser('User2');
        foreach ([2, 5] as $spaceId) {
            $follow = new Follow(['object_model' => Space::class, 'object_id' => $spaceId, 'user_id' => $user->id]);
            $this->assertTrue($follow->save());
        }

        $spaceIds = Follow::getFollowedSpacesQuery($user)->select('space.id')->column();
        $this->assertEquals([2], array_map('intval', $spaceIds));
    }

}
