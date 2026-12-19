<?php

declare(strict_types=1);

namespace activity\unit;

use Codeception\Specify;
use humhub\modules\activity\components\MailSummary;
use humhub\modules\activity\models\Activity;
use humhub\modules\activity\services\ActivityListService;
use humhub\modules\activity\services\ActivityManager;
use humhub\modules\activity\tests\codeception\activities\TestGroupedNamesActivity;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class ActivityQueryTest extends HumHubDbTestCase
{
    use Specify;

    public function testActivitiesOfBlockedUsersAreExcluded()
    {
        $space = Space::findOne(['id' => 3]); // Admin, User1 and User2 are members
        $blockedUser = User::findOne(['username' => 'User1']);
        $reader = User::findOne(['username' => 'User2']);

        $this->becomeUser('User1');
        $blockedUserPost = $this->createPost($space, Content::VISIBILITY_PRIVATE, 'Post of a blocked user');
        $this->becomeUser('Admin');
        $otherUserPost = $this->createPost($space, Content::VISIBILITY_PRIVATE, 'Post of another user');

        $this->becomeUser('User2');
        $this->assertTrue($blockedUser->blockForUser($reader));

        try {
            // Activity box of the Space and of the dashboard
            foreach ([$space, null] as $container) {
                $contentIds = $this->getActivityContentIds($container);
                $this->assertContains($otherUserPost->content->id, $contentIds);
                $this->assertNotContains($blockedUserPost->content->id, $contentIds);
            }

            // Mail summary
            $activities = (new MailSummary(['user' => $reader, 'interval' => MailSummary::INTERVAL_DAILY]))->getActivities();
            $contentIds = array_map(static fn(Activity $activity) => $activity->content_id, $activities);
            $this->assertContains($otherUserPost->content->id, $contentIds);
            $this->assertNotContains($blockedUserPost->content->id, $contentIds);
        } finally {
            $blockedUser->unblockForUser($reader);
        }
    }

    public function testBlockedUserIsNotNamedInGroupedActivity()
    {
        $post = Post::findOne(['id' => 1]);
        $blockedUser = User::findOne(['username' => 'User1']);
        $reader = User::findOne(['username' => 'User2']);

        $this->becomeUser('User3');
        ActivityManager::dispatch(TestGroupedNamesActivity::class, $post);
        $this->becomeUser('Admin');
        ActivityManager::dispatch(TestGroupedNamesActivity::class, $post);
        // The latest one, so it would be the first name after the author's
        $this->becomeUser('User1');
        ActivityManager::dispatch(TestGroupedNamesActivity::class, $post);

        $this->becomeUser('User2');
        $this->assertTrue($blockedUser->blockForUser($reader));

        try {
            $record = Activity::find()
                ->enableGrouping()
                ->defaultScopes($reader)
                ->andWhere(['activity.class' => TestGroupedNamesActivity::class])
                ->one();
            $entry = ActivityManager::load($record);

            $this->assertEquals(2, $entry->groupCount);
            $this->assertNotContains($blockedUser->id, array_map(
                static fn(User $user) => $user->id,
                $entry->getGroupingService()->getOtherGroupedUsers($reader),
            ));
            $this->assertStringNotContainsString($blockedUser->displayName, $entry->asWeb());
        } finally {
            $blockedUser->unblockForUser($reader);
        }
    }

    public function testGuestActivitiesAreLimitedToGuestVisibleContainers(): void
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
        $contentIds = $this->getActivityContentIds($guestSpace);
        $this->assertContains($guestSpacePost->content->id, $contentIds);
        $this->assertNotContains($guestSpacePrivatePost->content->id, $contentIds);
        $this->assertNotContains($otherGuestSpacePost->content->id, $contentIds);
        $this->assertNotContains($registeredOnlySpacePost->content->id, $contentIds);
        $this->assertNotContains($profilePost->content->id, $contentIds);

        $this->assertEmpty($this->getActivityContentIds($registeredOnlySpace));
        $this->assertEmpty($this->getActivityContentIds($profile));

        // Activity box without a container: public activities of the Spaces visible for guests
        $contentIds = $this->getActivityContentIds(null);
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

    private function getActivityContentIds(?ContentContainerActiveRecord $container): array
    {
        $activities = ActivityListService::query($container?->contentContainerRecord)->all();

        return array_map(static fn(Activity $activity) => $activity->content_id, $activities);
    }
}
