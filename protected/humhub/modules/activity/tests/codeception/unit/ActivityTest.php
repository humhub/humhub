<?php

declare(strict_types=1);

namespace humhub\modules\activity\tests\codeception\unit;

use humhub\components\Event;
use humhub\models\RecordMap;
use humhub\modules\activity\components\BaseContentActivity;
use humhub\modules\activity\events\BeforeDispatchEvent;
use humhub\modules\activity\live\NewActivity;
use humhub\modules\activity\models\Activity;
use humhub\modules\activity\services\ActivityManager;
use humhub\modules\activity\services\RenderService;
use humhub\modules\activity\tests\codeception\activities\TestActivity;
use humhub\modules\comment\activities\NewCommentActivity;
use humhub\modules\comment\models\Comment;
use humhub\modules\content\activities\ContentCreatedActivity;
use humhub\modules\content\models\Content;
use humhub\modules\like\activities\LikeActivity;
use humhub\modules\like\models\Like;
use humhub\modules\like\services\LikeService;
use humhub\modules\live\components\LiveEvent;
use humhub\modules\live\models\Live;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\activities\FollowActivity;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\InvalidCallException;

class ActivityTest extends HumHubDbTestCase
{
    public function testCreateActivity(): void
    {
        $this->becomeUser('User2');
        $post = Post::findOne(['id' => 1]);

        TestActivity::send($post);

        $record = Activity::findOne(['class' => TestActivity::class]);
        $this->assertInstanceOf(Activity::class, $record, 'Activity record persisted');

        $testActivity = ActivityManager::load($record);
        $this->assertNotNull($testActivity, 'Get BaseActivity from Activity Record');

        $this->assertSame(TestActivity::class, $testActivity::class);
        $this->assertEquals($record->content->polymorphicRelation->id, $post->id);
        $this->assertEquals($record->contentcontainer_id, $post->content->contentcontainer_id);
    }

    public function testCreateActivityOnGlobalContent(): void
    {
        $this->becomeUser('User2');

        $post = new Post(['message' => 'Global content']);
        $this->assertTrue($post->save());
        $this->assertNull($post->content->contentcontainer_id);

        // Commenting on global content dispatches NewCommentActivity without a container
        $comment = new Comment([
            'message' => 'Comment on global content',
            'content_id' => $post->content->id,
        ]);
        $this->assertTrue($comment->save());

        $record = Activity::findOne(['class' => NewCommentActivity::class]);
        $this->assertInstanceOf(Activity::class, $record, 'Activity record persisted');
        $this->assertNull($record->contentcontainer_id);

        $activity = ActivityManager::load($record);
        $this->assertNull($activity->contentContainer);

        // The web output is the activity's own sentence now, rendered by the ActivityBox
        // island around it - see ActivitySerializer.
        $this->assertNotEmpty($activity->asWeb());

        $renderService = new RenderService($record);
        $this->assertNotEmpty($renderService->getMailText());
        $this->assertNotEmpty($renderService->getMailHtml());
    }

    public function testDispatchSendsALiveEvent(): void
    {
        $this->becomeUser('User2');
        $post = Post::findOne(['id' => 1]);

        $activity = TestActivity::send($post);
        $event = $this->latestLiveEvent();

        $this->assertInstanceOf(NewActivity::class, $event, 'A new activity announces itself');
        $this->assertEquals($activity->record->id, $event->activityId);
        $this->assertEquals($post->content->contentcontainer_id, $event->contentContainerId);
        $this->assertEquals($post->content->container->guid, $event->containerGuid);
        // The audience of the activity is the audience of the content it is about.
        $this->assertEquals($post->content->visibility, $event->visibility);
    }

    public function testDispatchWithoutContainerSendsNoLiveEvent(): void
    {
        $this->becomeUser('User2');

        $post = new Post(['message' => 'Global content']);
        $this->assertTrue($post->save());
        $this->assertNull($post->content->contentcontainer_id);

        Live::deleteAll();
        TestActivity::send($post);

        // The live system routes by container - an activity without one has no audience.
        $this->assertNull($this->latestLiveEvent());
    }

    public function testSendReturnsTheActivityOfTheClass(): void
    {
        $post = Post::findOne(['id' => 1]);
        $user = User::findOne(['id' => 3]);

        $activity = TestActivity::send($post, $user);

        $this->assertInstanceOf(TestActivity::class, $activity);
        $this->assertSame($user->id, $activity->user->id);
        $this->assertEquals($post->content->id, $activity->record->content_id);
    }

    public function testSendIsVetoedThroughTheEvent(): void
    {
        $post = Post::findOne(['id' => 1]);
        $user = User::findOne(['id' => 3]);
        $events = [];
        $handler = static function ($event) use (&$events): void {
            $events[] = $event;
            $event->isValid = false;
        };
        Event::on(ActivityManager::class, ActivityManager::EVENT_BEFORE_DISPATCH, $handler);

        try {
            $this->assertNull(TestActivity::send($post, $user));
            $this->assertNull(ActivityManager::dispatch(TestActivity::class, $post, $user), 'the deprecated dispatch() too');
        } finally {
            Event::off(ActivityManager::class, ActivityManager::EVENT_BEFORE_DISPATCH, $handler);
        }

        $this->assertNull(Activity::findOne(['class' => TestActivity::class]));
        $this->assertCount(2, $events);
        $this->assertInstanceOf(BeforeDispatchEvent::class, $events[0]);
        $this->assertSame(TestActivity::class, $events[0]->class);
        $this->assertSame($post, $events[0]->target);
        $this->assertSame($user, $events[0]->user);
    }

    public function testDeprecatedDispatchStillWorks(): void
    {
        $this->becomeUser('User2');

        $activity = ActivityManager::dispatch(TestActivity::class, Post::findOne(['id' => 1]));

        $this->assertInstanceOf(TestActivity::class, $activity);
        $this->assertInstanceOf(Activity::class, Activity::findOne(['class' => TestActivity::class]));
    }

    public function testSendNeedsAConcreteClass(): void
    {
        $this->expectException(InvalidCallException::class);
        BaseContentActivity::send(Post::findOne(['id' => 1]), User::findOne(['id' => 3]));
    }

    public function testUrlIsRelativeByDefault(): void
    {
        $followed = User::findOne(['id' => 1]);
        $activity = FollowActivity::send($followed, User::findOne(['id' => 3]));

        $this->assertSame($followed->getUrl(false), $activity->getUrl());
        $this->assertSame($followed->getUrl(true), $activity->getUrl(true));
        // the summary mail links absolute, with the "View online" of the notification mails
        $renderService = new RenderService($activity->record);
        $this->assertStringContainsString(
            'View online: ' . urldecode((string)$followed->getUrl(true)),
            $renderService->getMailText(),
        );
        $this->assertStringContainsString('>View online</a>', $renderService->getMailHtml());
    }

    private function latestLiveEvent(): ?LiveEvent
    {
        $record = Live::find()->orderBy(['id' => SORT_DESC])->one();

        return $record === null ? null : LiveEvent::fromSerialized($record->serialized_data);
    }

    public function testContentInMailHtmlHasOnlyTheTypeInBold(): void
    {
        $this->becomeUser('User2');
        $post = new Post(Space::findOne(['id' => 2]), Content::VISIBILITY_PUBLIC, ['message' => 'Hello World!']);
        $this->assertTrue($post->save());

        $record = Activity::findOne(['class' => ContentCreatedActivity::class, 'content_id' => $post->content->id]);
        $this->assertInstanceOf(Activity::class, $record, 'Activity record persisted');

        $this->assertSame(
            '<strong>Sara Tester</strong> created a new <strong>Post</strong> "Hello World!".',
            ActivityManager::load($record)->asMailHtml(),
        );
    }

    public function testDeleteRecord(): void
    {
        $this->becomeUser('User2');
        $post = Post::findOne(1);

        TestActivity::send($post);

        // Record exists
        $this->assertInstanceOf(Activity::class, Activity::findOne(['class' => TestActivity::class]));

        // Soft Delete
        $this->assertTrue($post->delete());

        // Record still exists
        $this->assertNotNull(Activity::findOne(['class' => TestActivity::class]));

        // Default Scope filtering soft deleted activities
        $this->assertNull(Activity::find()->defaultScopes(Yii::$app->user->identity)
            ->andWhere(['class' => TestActivity::class])->one());

        $this->assertTrue($post->hardDelete());

        $this->assertNull(Activity::findOne(['class' => TestActivity::class]));

        /*
        $post2 = Post::findOne(2);
        TestActivity::send($post2);
        $this->assertNotNull(Activity::findOne(['class' => TestActivity::class]));
        $post2->content->delete();
        $this->assertNotNull(Activity::findOne(['class' => TestActivity::class]));
        $post2->content->hardDelete();
        $this->assertNull(Activity::findOne(['class' => TestActivity::class]));
        */
    }

    public function testDeleteOriginator(): void
    {
        $this->becomeUser('User2');

        // Post (User 2 Space 2 Post Public)
        $post = Post::findOne(10);

        TestActivity::send($post);
        $activityRecord = Activity::findOne(['class' => TestActivity::class]);

        $this->assertInstanceOf(Activity::class, Activity::findOne(['activity.id' => $activityRecord->id]));
        Yii::$app->user->identity->softDelete();

        // Activity still there
        $this->assertNotNull(Activity::findOne(['activity.id' => $activityRecord->id]));

        Yii::$app->user->identity->delete();

        $this->assertNull(Activity::findOne(['activity.id' => $activityRecord->id]));
    }

    /**
     * A like or comment deleted by a concurrent request while its activity is written must not
     * leave an activity without its target behind, which could not be rendered
     */
    public function testDispatchDiscardsActivityWithoutTarget(): void
    {
        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);

        $like = new Like(['content_id' => $post->content->id]);
        $this->assertTrue($like->save());
        $recordId = RecordMap::getId($like);

        // The like is deleted (without its events, as by the foreign key to the liked record)
        // before its activity is written
        Like::deleteAll(['id' => $like->id]);
        Yii::$app->runtimeCache->flush();

        $this->assertNull(ActivityManager::dispatch(LikeActivity::class, $like, $like->createdBy));
        $this->assertFalse(Activity::find()->where(['content_addon_record_id' => $recordId])->exists());
    }

    /**
     * Changing the visibility of a content (or moving it) must not fail on an activity of the
     * content whose target is gone
     */
    public function testContentChangeWithActivityWithoutTarget(): void
    {
        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);
        $this->assertTrue((new LikeService($post))->like());

        $activity = Activity::findOne(['class' => LikeActivity::class, 'content_id' => $post->content->id]);
        $this->assertInstanceOf(\humhub\modules\activity\models\Activity::class, $activity);
        Like::deleteAll(['id' => RecordMap::getById($activity->content_addon_record_id, Like::class)->id]);
        Yii::$app->runtimeCache->flush();

        $this->becomeUser('Admin');
        $content = Content::findOne(['id' => $post->content->id]);
        $content->visibility = $content->visibility === Content::VISIBILITY_PUBLIC
            ? Content::VISIBILITY_PRIVATE
            : Content::VISIBILITY_PUBLIC;
        $this->assertTrue($content->save());
    }
}
