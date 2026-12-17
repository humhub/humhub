<?php

namespace activity\unit;

use Codeception\Specify;
use humhub\modules\activity\controllers\ActivityBoxController;
use humhub\modules\activity\models\Activity;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class ActivityQueryTest extends HumHubDbTestCase
{
    use Specify;

    public function testGuestActivitiesAreLimitedToGuestVisibleContainers()
    {
        $this->becomeUser('Admin');

        $guestSpace = Space::findOne(['id' => 2]);
        $this->assertEquals(Space::VISIBILITY_ALL, $guestSpace->visibility);
        $otherGuestSpace = Space::findOne(['id' => 3]);
        $this->assertEquals(Space::VISIBILITY_ALL, $otherGuestSpace->visibility);
        $registeredOnlySpace = Space::findOne(['id' => 1]);
        $this->assertEquals(Space::VISIBILITY_REGISTERED_ONLY, $registeredOnlySpace->visibility);
        $profile = User::findOne(['username' => 'User1']);
        $this->assertNotEquals(User::VISIBILITY_ALL, $profile->visibility);

        $guestSpacePost = $this->createPost($guestSpace, Content::VISIBILITY_PUBLIC, 'Guest space public');
        $guestSpacePrivatePost = $this->createPost($guestSpace, Content::VISIBILITY_PRIVATE, 'Guest space private');
        $otherGuestSpacePost = $this->createPost($otherGuestSpace, Content::VISIBILITY_PUBLIC, 'Other guest space public');
        $registeredOnlySpacePost = $this->createPost($registeredOnlySpace, Content::VISIBILITY_PUBLIC, 'Registered only public');
        $profilePost = $this->createPost($profile, Content::VISIBILITY_PUBLIC, 'Profile public');

        $this->logout();
        $this->allowGuestAccess();

        // Activity box of a Space: public activities of this Space only
        $contentIds = $this->getGuestActivityContentIds($guestSpace);
        $this->assertContains($guestSpacePost->content->id, $contentIds);
        $this->assertNotContains($guestSpacePrivatePost->content->id, $contentIds);
        $this->assertNotContains($otherGuestSpacePost->content->id, $contentIds);
        $this->assertNotContains($registeredOnlySpacePost->content->id, $contentIds);
        $this->assertNotContains($profilePost->content->id, $contentIds);

        $this->assertEmpty($this->getGuestActivityContentIds($registeredOnlySpace));
        $this->assertEmpty($this->getGuestActivityContentIds($profile));

        // Activity box without a container: public activities of the Spaces visible for guests
        $contentIds = $this->getGuestActivityContentIds(null);
        $this->assertContains($guestSpacePost->content->id, $contentIds);
        $this->assertContains($otherGuestSpacePost->content->id, $contentIds);
        $this->assertNotContains($guestSpacePrivatePost->content->id, $contentIds);
        $this->assertNotContains($registeredOnlySpacePost->content->id, $contentIds);
        $this->assertNotContains($profilePost->content->id, $contentIds);
    }

    private function createPost(ContentContainerActiveRecord $container, int $visibility, string $message): Post
    {
        $post = new Post($container, $visibility, ['message' => $message]);
        $this->assertTrue($post->save());

        return $post;
    }

    private function getGuestActivityContentIds(?ContentContainerActiveRecord $container): array
    {
        $activities = ActivityBoxController::getQuery($container?->contentContainerRecord)->all();

        return array_map(static fn(Activity $activity) => $activity->content_id, $activities);
    }
}
