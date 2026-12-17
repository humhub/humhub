<?php

namespace activity\unit;

use Codeception\Specify;
use humhub\models\RecordMap;
use humhub\modules\activity\models\Activity;
use humhub\modules\activity\widgets\ActivityBox;
use humhub\modules\like\activities\LikeActivity;
use humhub\modules\like\models\Like;
use humhub\modules\like\services\LikeService;
use humhub\modules\post\models\Post;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class ActivityRenderingTest extends HumHubDbTestCase
{
    use Specify;

    public function testRenderActivity()
    {
        $activity = $this->createLikeActivity();

        $this->assertStringContainsString('activity-entry', ActivityBox::renderActivity($activity));
    }

    /**
     * An activity whose target is gone (e.g. a like removed by a concurrent request while
     * its activity was written) must not break the activity box of the dashboard and the
     * Space for everyone
     */
    public function testRenderActivityWithoutTarget()
    {
        $activity = $this->createLikeActivity();

        // Remove the like without its events, as the foreign key to the liked record does
        $like = RecordMap::getById($activity->content_addon_record_id, Like::class);
        $this->assertNotNull($like);
        Like::deleteAll(['id' => $like->id]);
        Yii::$app->runtimeCache->flush();

        $this->assertSame('', ActivityBox::renderActivity($activity));
    }

    private function createLikeActivity(): Activity
    {
        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);
        $this->assertTrue((new LikeService($post))->like());

        $activity = Activity::findOne(['class' => LikeActivity::class, 'content_id' => $post->content->id]);
        $this->assertNotNull($activity);

        return $activity;
    }
}
