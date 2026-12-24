<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\like;

use humhub\models\RecordMap;
use humhub\modules\comment\models\Comment;
use humhub\modules\like\activities\LikeActivity;
use humhub\modules\like\notifications\NewLikeNotification;
use humhub\modules\like\services\LikeService;
use humhub\modules\notification\components\NotificationManager;
use humhub\modules\notification\models\Notification;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use yii\base\Event;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use humhub\modules\like\models\Like;
use Yii;

class LikeTest extends HumHubDbTestCase
{
    public function testLikePost(): void
    {
        $this->becomeUser('User2');

        $likeService = new LikeService(Post::findOne(['id' => 1]));

        $this->assertSame(0, $likeService->getCount());
        $this->assertTrue($likeService->like());
        $this->assertSame(1, $likeService->getCount());

        $this->assertMailSent(1);
        $this->assertHasNotification(NewLikeNotification::class, Post::findOne(['id' => 1]), 3, 1);
        $this->assertHasActivity(LikeActivity::class, Like::findOne(['content_id' => 1, 'created_by' => 3]));
    }

    public function testNotificationHtmlForPostWithoutText(): void
    {
        $this->becomeUser('User2');

        $post = new Post(['scenario' => Post::SCENARIO_HAS_FILES, 'message' => '']);
        $post->silentContentCreation = true;
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $post->save();

        $likeService = new LikeService($post);
        $this->assertTrue($likeService->like());

        // the author likes their own post, so no notification was dispatched
        $record = new Notification([
            'class' => NewLikeNotification::class,
            'user_id' => 1,
            'originator_id' => 3,
            'content_id' => $post->content->id,
            'contentcontainer_id' => $post->content->contentcontainer_id,
        ]);
        $this->assertTrue($record->save());
        $html = NotificationManager::fromRecord($record)->asWeb();

        $this->assertStringEndsWith('likes your Post.', $html);
    }

    public function testLikesOnOnePostGroup(): void
    {
        // post 2: public post of Admin on their profile
        $post = Post::findOne(['id' => 2]);
        $admin = User::findOne(['id' => 1]);

        $this->becomeUser('User1');
        $this->assertTrue((new LikeService($post))->like());
        $this->becomeUser('User2');
        $this->assertTrue((new LikeService($post))->like());

        $this->assertEqualsNotificationCount(2, NewLikeNotification::class, $post, null, 1);

        $rows = Notification::find()->forUser($admin)->grouped()->andWhere(['notification.class' => NewLikeNotification::class])->all();
        $this->assertCount(1, $rows);
        $notification = NotificationManager::load($rows[0]);
        $this->assertSame(2, $notification->groupCount);
        $web = $notification->asWeb();
        $this->assertStringContainsString(User::findOne(['id' => 2])->displayName, $web);
        $this->assertStringContainsString(User::findOne(['id' => 3])->displayName, $web);
        $this->assertStringContainsString(' like your ', $notification->asMailSubject());

        // un-like by User2 removes their notification
        $this->assertTrue((new LikeService($post))->unlike());
        $this->assertHasNoNotification(NewLikeNotification::class, $post, 3, 1);
        $this->assertEqualsNotificationCount(1, NewLikeNotification::class, $post, 2, 1);
    }

    public function testLikeOnACommentIsAboutTheComment(): void
    {
        $post = Post::findOne(['id' => 2]);

        $this->becomeUser('User1');
        $comment = new Comment(['message' => 'Liked comment', 'content_id' => $post->content->id]);
        $this->assertTrue($comment->save());

        $this->becomeUser('User2');
        $this->assertTrue((new LikeService($comment))->like());

        // the comment's author is notified, not the post's
        $this->assertHasNotification(NewLikeNotification::class, $comment, 3, 2);
        $this->assertHasNoNotification(NewLikeNotification::class, $post, 3);

        $record = Notification::findOne(['class' => NewLikeNotification::class, 'user_id' => 2]);
        $this->assertStringContainsString('Liked comment', NotificationManager::load($record)->asWeb());
        // links to the comment itself, not only to the post
        $this->assertSame($comment->getUrl(true), NotificationManager::load($record)->getUrl(true));
    }

    public function testNotificationMailOfCommentLike(): void
    {
        $this->becomeUser('User2');

        $post = new Post(['message' => 'Test post']);
        $post->silentContentCreation = true;
        $post->content->setContainer(Space::findOne(['id' => 3]));
        $this->assertTrue($post->save());

        $this->becomeUser('User1');
        $comment = new Comment(['message' => 'Test comment', 'content_id' => $post->content->id]);
        $this->assertTrue($comment->save());

        Yii::$app->getModule('notification')->settings->user(User::findOne(['id' => 2]))->set('notification.like_email', 1);

        $this->becomeUser('User2');
        $this->assertTrue((new LikeService($comment))->like());

        $this->assertEqualsLastEmailTo('user1@example.com');
        $this->assertEqualsLastEmailSubject('Sara Tester likes your Comment "Test comment".');
    }

    public function testDeleteLikesOnContentHardDelete(): void
    {
        $this->becomeUser('User2');

        $post = Post::findOne(['id' => 1]);
        $likeService = new LikeService($post);

        $this->assertTrue($likeService->like());
        $this->assertInstanceOf(Like::class, Like::findOne(['content_id' => $post->content->id]));

        $this->assertTrue($post->hardDelete());
        $this->assertNull(Like::findOne(['content_id' => $post->content->id]));
    }

    public function testDeleteLikesOfLikesWithoutRecursion(): void
    {
        $this->becomeUser('User1');

        $comment = new Comment(['message' => 'Test comment', 'content_id' => Post::findOne(['id' => 10])->content->id]);
        $this->assertTrue($comment->save());

        // A like cannot be liked, but a chain of likes of likes may have been stored before
        $target = $comment;
        for ($i = 0; $i < 5; $i++) {
            $like = new Like(['content_id' => $comment->content_id, 'content_addon_record_id' => RecordMap::getId($target)]);
            $this->assertTrue($like->save());
            $target = $like;
        }

        $depth = 0;
        $maxDepth = 0;
        $onBeforeDelete = function () use (&$depth, &$maxDepth): void {
            $maxDepth = max($maxDepth, ++$depth);
        };
        $onAfterDelete = function () use (&$depth): void {
            $depth--;
        };
        Event::on(Like::class, Like::EVENT_BEFORE_DELETE, $onBeforeDelete);
        Event::on(Like::class, Like::EVENT_AFTER_DELETE, $onAfterDelete);
        try {
            $this->assertEquals(1, $comment->delete());
        } finally {
            Event::off(Like::class, Like::EVENT_BEFORE_DELETE, $onBeforeDelete);
            Event::off(Like::class, Like::EVENT_AFTER_DELETE, $onAfterDelete);
        }

        $this->assertFalse(Like::find()->where(['content_id' => $comment->content_id])->exists());
        // The likes are deleted one after the other, not one nested delete per level of the chain
        $this->assertEquals(1, $maxDepth);
    }

}
