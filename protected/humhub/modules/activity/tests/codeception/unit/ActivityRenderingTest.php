<?php

declare(strict_types=1);

namespace humhub\modules\activity\tests\codeception\unit;

use humhub\modules\activity\models\Activity;
use humhub\modules\activity\services\ActivityManager;
use humhub\modules\activity\tests\codeception\activities\TestLegacyContentActivity;
use humhub\modules\activity\tests\codeception\activities\TestLegacyParamsActivity;
use humhub\modules\activity\tests\codeception\activities\TestMessageParamsActivity;
use humhub\modules\activity\tests\codeception\activities\TestRedactedActivity;
use humhub\modules\activity\tests\codeception\activities\TestSpaceNameActivity;
use humhub\modules\comment\activities\NewCommentActivity;
use humhub\modules\comment\models\Comment;
use humhub\modules\content\activities\ContentCreatedActivity;
use humhub\modules\content\models\Content;
use humhub\modules\like\activities\LikeActivity;
use humhub\modules\like\services\LikeService;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\activities\FollowActivity;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class ActivityRenderingTest extends HumHubDbTestCase
{
    public function testMessageParamsAreRenderedPerOutput(): void
    {
        $this->becomeUser('User2');
        $activity = TestMessageParamsActivity::send(Space::findOne(['id' => 1]));

        $html = '<strong>Sara Tester</strong> saw <strong>A &lt;b&gt;&amp;&lt;/b&gt; &quot;title&quot;</strong>'
            . ' by <strong>Admin Tester</strong> (x &lt;…, a &amp; b, 3)';

        $this->assertSame($html, $activity->asWeb());
        $this->assertSame($html, $activity->asMailHtml());
        $this->assertSame('Sara Tester saw “A <b>&</b> "title"” by Admin Tester (x <…, a & b, 3)', $activity->asMailText());
    }

    public function testSpaceNameIsBuiltInForEveryActivityOfASpace(): void
    {
        $this->becomeUser('User2');
        $space = Space::findOne(['id' => 1]);
        $post = new Post($space, ['message' => 'In a space']);
        $post->save();

        $activity = TestSpaceNameActivity::send($post);

        $this->assertSame($space->id, $activity->getSpace()?->id);
        $this->assertSame('<strong>Sara Tester</strong> wrote in <strong>' . $space->name . '</strong>', $activity->asWeb());
        $this->assertSame('Sara Tester wrote in ' . $space->name, $activity->asMailText());

        $post = new Post(User::findOne(['id' => 3]), ['message' => 'On a profile']);
        $post->save();

        $activity = TestSpaceNameActivity::send($post);

        $this->assertNull($activity->getSpace());
        $this->assertSame('Sara Tester wrote in (no space)', $activity->asMailText());
    }

    public function testDeprecatedParamMethodsStillWork(): void
    {
        $this->becomeUser('User2');
        $activity = TestLegacyParamsActivity::send(Space::findOne(['id' => 1]));

        // The override of getMessageParamsWeb() wins on the web and, as in 1.19, in the HTML mail;
        // a parameter added in getMessageParamsMailText() alone reaches the web too, as in 1.19.
        $this->assertSame('<em>Sara Tester</em>|<i>web</i>|from text', $activity->asWeb());
        $this->assertSame('<em>Sara Tester</em>|<i>web</i>|from text', $activity->asMailHtml());
        $this->assertSame('Sara Tester|text|from text', $activity->asMailText());
    }

    public function testDeprecatedParamMethodsOfContentActivityStillWork(): void
    {
        $this->becomeUser('User2');
        $post = new Post(Space::findOne(['id' => 1]), ['message' => 'Tom & Jerry']);
        $this->assertTrue($post->save());

        $activity = TestLegacyContentActivity::send($post);

        $this->assertSame('<strong>Sara Tester</strong> Post "Tom &amp; Jerry" [web]', $activity->asWeb());
        $this->assertSame('<strong>Sara Tester</strong> <strong>Post</strong> "Tom &amp; Jerry" [html]', $activity->asMailHtml());
        // decoded since 1.20, like notifications
        $this->assertSame('Sara Tester Post "Tom & Jerry" [text]', $activity->asMailText());
    }

    public function testPlainTextMailsDecodeTheContentInfo(): void
    {
        $this->becomeUser('User2');
        $space = Space::findOne(['id' => 1]);
        $post = new Post($space, ['message' => 'Tom <b>& "Jerry"</b>']);
        $this->assertTrue($post->save());

        $created = ActivityManager::load(Activity::findOne(['class' => ContentCreatedActivity::class, 'content_id' => $post->content->id]));
        $this->assertSame('Sara Tester created a new Post "Tom <b>& "Jerry"</b>".', $created->asMailText());
        $this->assertStringContainsString('Tom &lt;b&gt;&amp; &quot;Jerry&quot;&lt;/b&gt;', $created->asWeb());
        $this->assertStringContainsString('Tom &lt;b&gt;&amp; &quot;Jerry&quot;&lt;/b&gt;', $created->asMailHtml());

        $this->becomeUser('User3');
        (new LikeService($post))->like();
        $like = ActivityManager::load(Activity::findOne(['class' => LikeActivity::class, 'content_id' => $post->content->id]));
        $this->assertSame('Andreas Tester likes Post "Tom <b>& "Jerry"</b>".', $like->asMailText());
        $this->assertStringContainsString('Tom &lt;b&gt;&amp; &quot;Jerry&quot;&lt;/b&gt;', $like->asWeb());
    }

    public function testRedactedMessageGetsNoContentParams(): void
    {
        $this->becomeUser('User2');
        $activity = TestRedactedActivity::send(Space::findOne(['id' => 1]));

        $this->assertSame('<strong>Sara Tester</strong> saw something by <strong>Admin Tester</strong>', $activity->asRedactedHtml());
        $this->assertSame('Sara Tester saw something by Admin Tester', $activity->asRedactedText());
        // the names and the count, and the user parameter - no title, note or other values
        $this->assertSame(['displayName', 'displayNames', 'groupCount', 'other'], array_keys(TestRedactedActivity::$redactedParams));
    }

    public function testRedactedMessageFallsBackToTheTitle(): void
    {
        $this->becomeUser('User2');
        $activity = TestMessageParamsActivity::send(Space::findOne(['id' => 1]));

        $this->assertSame('<strong>Sara Tester</strong>: New activity', $activity->asRedactedHtml());
        $this->assertSame('Sara Tester: New activity', $activity->asRedactedText());
    }

    public function testRedactedMessageIsTheSentenceWhenItNamesNoContent(): void
    {
        $this->becomeUser('User2');
        $follow = FollowActivity::send(User::findOne(['id' => 3]), User::findOne(['id' => 2]));

        $this->assertSame($follow->asMailText(), $follow->asRedactedText());
        $this->assertSame('Peter Tester now follows Sara Tester.', $follow->asRedactedText());
    }

    public function testLegacyParamsGetNoAutomaticRedactedMessage(): void
    {
        $this->becomeUser('User2');
        $activity = TestLegacyParamsActivity::send(Space::findOne(['id' => 1]));

        $this->assertSame('Sara Tester: New activity', $activity->asRedactedText());
    }

    public function testRedactedMessagesOfCoreActivities(): void
    {
        $this->becomeUser('User2');
        $post = new Post(Space::findOne(['id' => 1]), ['message' => 'Secret <b>plans</b>']);
        $this->assertTrue($post->save());

        $created = ActivityManager::load(Activity::findOne(['class' => ContentCreatedActivity::class, 'content_id' => $post->content->id]));
        $this->assertSame('Sara Tester created a new Post.', $created->asRedactedText());
        $this->assertSame('<strong>Sara Tester</strong> created a new Post.', $created->asRedactedHtml());

        $this->becomeUser('User3');
        (new LikeService($post))->like();
        $like = ActivityManager::load(Activity::findOne(['class' => LikeActivity::class, 'content_id' => $post->content->id]));
        $this->assertSame('Andreas Tester likes a Post.', $like->asRedactedText());

        $comment = new Comment(['message' => 'Secret comment', 'content_id' => $post->content->id]);
        $this->assertTrue($comment->save());
        $commented = ActivityManager::load(Activity::findOne(['class' => NewCommentActivity::class, 'content_id' => $post->content->id]));
        $this->assertSame('Andreas Tester commented on a Post.', $commented->asRedactedText());

        (new LikeService($comment))->like();
        $commentLike = ActivityManager::load(Activity::find()->andWhere(['class' => LikeActivity::class, 'content_id' => $post->content->id])->orderBy(['id' => SORT_DESC])->one());
        $this->assertSame('Andreas Tester likes a comment.', $commentLike->asRedactedText());
    }

    /**
     * While the comment module hides comments from guests, the activity box shows guests the
     * sentence without the comment, also for a liked comment. Logged-in users and mails, which
     * are rendered without a logged-in user, keep the comment.
     */
    public function testCommentsHiddenFromGuests(): void
    {
        $this->becomeUser('User2');
        $post = new Post(Space::findOne(['id' => 1]), Content::VISIBILITY_PUBLIC, ['message' => 'Public post']);
        $this->assertTrue($post->save());
        $comment = new Comment(['message' => 'Secret comment', 'content_id' => $post->content->id]);
        $this->assertTrue($comment->save());

        $this->becomeUser('User3');
        $this->assertTrue((new LikeService($comment))->like());

        $commented = Activity::findOne(['class' => NewCommentActivity::class, 'content_id' => $post->content->id]);
        $commentLike = Activity::findOne(['class' => LikeActivity::class, 'content_id' => $post->content->id]);
        $this->assertInstanceOf(\humhub\modules\activity\models\Activity::class, $commented);
        $this->assertInstanceOf(\humhub\modules\activity\models\Activity::class, $commentLike);

        $module = Yii::$app->getModule('comment');
        self::allowGuestAccess();
        $this->logout();

        try {
            // Guests see the comments by default
            $this->assertStringContainsString('Secret comment', ActivityManager::load($commented)->asWeb());
            $this->assertStringContainsString('Secret comment', ActivityManager::load($commentLike)->asWeb());

            $module->guestHideComments = true;
            $this->assertSame('<strong>Sara Tester</strong> commented on a Post.', ActivityManager::load($commented)->asWeb());
            $this->assertSame('<strong>Andreas Tester</strong> likes a comment.', ActivityManager::load($commentLike)->asWeb());
            $this->assertStringContainsString('Secret comment', ActivityManager::load($commented)->asMailText());
            $this->assertStringContainsString('Secret comment', ActivityManager::load($commented)->asMailHtml());
            $this->assertStringContainsString('Secret comment', ActivityManager::load($commentLike)->asMailText());

            $this->becomeUser('Admin');
            $this->assertStringContainsString('Secret comment', ActivityManager::load($commented)->asWeb());
            $this->assertStringContainsString('Secret comment', ActivityManager::load($commentLike)->asWeb());
        } finally {
            $module->guestHideComments = false;
        }
    }
}
