<?php

namespace humhub\modules\activity\tests\codeception\unit;

use Codeception\Specify;
use humhub\models\RecordMap;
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
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class ActivityTest extends HumHubDbTestCase
{
    use Specify;

    public function testCreateActivity()
    {
        $this->becomeUser('User2');
        $post = Post::findOne(['id' => 1]);

        ActivityManager::dispatch(TestActivity::class, $post);

        $record = Activity::findOne(['class' => TestActivity::class]);
        $this->assertNotNull($record, 'Activity record persisted');

        $testActivity = ActivityManager::load($record);
        $this->assertNotNull($testActivity, 'Get BaseActivity from Activity Record');

        $this->assertEquals(TestActivity::class, $testActivity::class);
        $this->assertEquals($record->content->polymorphicRelation->id, $post->id);
        $this->assertEquals($record->contentcontainer_id, $post->content->contentcontainer_id);
    }

    public function testCreateActivityOnGlobalContent()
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
        $this->assertNotNull($record, 'Activity record persisted');
        $this->assertNull($record->contentcontainer_id);

        $activity = ActivityManager::load($record);
        $this->assertNull($activity->contentContainer);

        $renderService = new RenderService($record);
        $this->assertNotEmpty($renderService->getWeb());
        $this->assertNotEmpty($renderService->getMailText());
        $this->assertNotEmpty($renderService->getMailHtml());
    }

    public function testContentInMailHtmlHasOnlyTheTypeInBold()
    {
        $this->becomeUser('User2');
        $post = new Post(Space::findOne(['id' => 2]), Content::VISIBILITY_PUBLIC, ['message' => 'Hello World!']);
        $this->assertTrue($post->save());

        $record = Activity::findOne(['class' => ContentCreatedActivity::class, 'content_id' => $post->content->id]);
        $this->assertNotNull($record, 'Activity record persisted');

        $this->assertEquals(
            '<strong>Sara Tester</strong> created a new <strong>post</strong> "Hello World!".',
            ActivityManager::load($record)->asMailHtml(),
        );
    }

    public function testDeleteRecord()
    {
        $this->becomeUser('User2');
        $post = Post::findOne(1);

        ActivityManager::dispatch(TestActivity::class, $post);

        // Record exists
        $this->assertNotNull(Activity::findOne(['class' => TestActivity::class]));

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
        ActivityManager::dispatch(TestActivity::class, $post2);
        $this->assertNotNull(Activity::findOne(['class' => TestActivity::class]));
        $post2->content->delete();
        $this->assertNotNull(Activity::findOne(['class' => TestActivity::class]));
        $post2->content->hardDelete();
        $this->assertNull(Activity::findOne(['class' => TestActivity::class]));
        */
    }

    public function testDeleteOriginator()
    {
        $this->becomeUser('User2');

        // Post (User 2 Space 2 Post Public)
        $post = Post::findOne(10);

        ActivityManager::dispatch(TestActivity::class, $post);
        $activityRecord = Activity::findOne(['class' => TestActivity::class]);


        $this->assertNotNull(Activity::findOne(['activity.id' => $activityRecord->id]));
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
    public function testDispatchDiscardsActivityWithoutTarget()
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
    public function testContentChangeWithActivityWithoutTarget()
    {
        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);
        $this->assertTrue((new LikeService($post))->like());

        $activity = Activity::findOne(['class' => LikeActivity::class, 'content_id' => $post->content->id]);
        $this->assertNotNull($activity);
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
