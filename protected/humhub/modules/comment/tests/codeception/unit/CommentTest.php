<?php

namespace tests\codeception\unit\modules\comment\components;

use humhub\modules\activity\models\Activity;
use humhub\modules\comment\live\NewComment as NewCommentLive;
use humhub\modules\live\models\Live;
use humhub\modules\notification\models\Notification;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Codeception\Specify;
use humhub\modules\post\models\Post;
use humhub\modules\comment\models\Comment;
use humhub\modules\comment\widgets\ShowMore;
use humhub\modules\space\models\Space;
use Yii;

class CommentTest extends HumHubDbTestCase
{
    use Specify;

    public function testCreateComment()
    {
        // Post 11 is a private Post in Space 2 (id 2), followed by Admin (id 1).
        // Admin needs to be a member of Space 2 to actually be allowed to view the
        // private Post, otherwise the notification must not be sent to him.
        Space::findOne(['id' => 2])->addMember(1, 1, true);

        $this->becomeUser('User2');

        $comment = new Comment([
            'message' => 'User2 comment!',
            'object_model' => Post::class,
            'object_id' => 11,
        ]);

        $comment->save();

        $this->assertMailSent(1);
        $this->assertEqualsLastEmailSubject('Sara Tester commented post "User 2 Space 2 Post Private" in space Space 2');
        $this->assertNotEmpty($comment->id);
        $this->assertNotEmpty($comment->content->getPolymorphicRelation()->getFollowersWithNotificationQuery());

        $this->assertNotNull(Activity::findOne(['object_model' => Comment::class, 'object_id' => $comment->id]));
        $this->assertNotNull(Notification::findOne(['source_class' => Comment::class, 'source_pk' => $comment->id]));
    }

    public function testReplyToReplyIsAttachedToTopLevelComment()
    {
        $this->becomeUser('User2');

        $root = new Comment(['message' => 'Root comment', 'object_model' => Post::class, 'object_id' => 11]);
        $this->assertTrue($root->save());
        $reply = new Comment(['message' => 'Reply', 'object_model' => Comment::class, 'object_id' => $root->id]);
        $this->assertTrue($reply->save());
        $this->assertEquals($root->id, Comment::findOne(['id' => $reply->id])->object_id);

        // Only one level of replies is supported, a reply to a reply belongs to the top level comment
        $replyToReply = new Comment(['message' => 'Reply to reply', 'object_model' => Comment::class, 'object_id' => $reply->id]);
        $this->assertTrue($replyToReply->save());
        $this->assertEquals($root->id, Comment::findOne(['id' => $replyToReply->id])->object_id);
        $this->assertEquals(0, Comment::GetCommentCount(Comment::class, $reply->id));

        // Also below a deeper chain that was stored before
        Comment::updateAll(['object_id' => $reply->id], ['id' => $replyToReply->id]);
        $replyInChain = new Comment(['message' => 'Reply in chain', 'object_model' => Comment::class, 'object_id' => $replyToReply->id]);
        $this->assertTrue($replyInChain->save());
        $this->assertEquals($root->id, Comment::findOne(['id' => $replyInChain->id])->object_id);
    }

    public function testDeleteUser()
    {
        $this->becomeUser('User2');

        $comment = new Comment([
            'message' => 'User2 comment!',
            'object_model' => Post::class,
            'object_id' => 11,
        ]);

        $comment->save();

        $user2 = User::findOne(['id' => 3]);
        $user2->delete();

        $this->assertNull(Comment::findOne(['id' => $comment->id]));
    }

    public function testDeleteCommentedContent()
    {
        $this->becomeUser('User2');

        $comment = new Comment([
            'message' => 'User2 comment!',
            'object_model' => Post::class,
            'object_id' => 11,
        ]);

        $comment->save();

        $post = Post::findOne(['id' => 11]);
        $post->hardDelete();

        $this->assertNull(Comment::findOne(['id' => $comment->id]));
    }

    public function testGetCommentLimited()
    {
        $this->becomeUser('User2');

        (new Comment([
            'message' => 'Test comment1',
            'object_model' => Post::class,
            'object_id' => 11,
        ]))->save();

        (new Comment([
            'message' => 'Test comment2',
            'object_model' => Post::class,
            'object_id' => 11,
        ]))->save();

        (new Comment([
            'message' => 'Test comment3',
            'object_model' => Post::class,
            'object_id' => 11,
        ]))->save();

        $comments = Comment::GetCommentsLimited(Post::class, 11, 2);
        $this->assertCount(2, $comments);
        $this->assertEquals('Test comment2', $comments[0]->message);
        $this->assertEquals('Test comment3', $comments[1]->message);

    }

    public function testGetMoreCommentsWithNegativePageSize()
    {
        $this->becomeUser('User2');

        for ($i = 1; $i <= 12; $i++) {
            $this->assertTrue((new Comment(['message' => 'Test comment' . $i, 'object_model' => Post::class, 'object_id' => 11]))->save());
        }

        // A negative page size must not remove the LIMIT of the query and load all comments
        $post = Post::findOne(['id' => 11]);
        $defaultPageSize = Yii::$app->getModule('comment')->commentsBlockLoadSize;
        $this->assertCount($defaultPageSize, Comment::getMoreComments($post, null, ShowMore::TYPE_PREVIOUS, -3));
        $this->assertCount($defaultPageSize, Comment::getMoreComments($post, null, ShowMore::TYPE_NEXT, -3));
        $this->assertCount(2, Comment::getMoreComments($post, null, ShowMore::TYPE_PREVIOUS, 2));
    }

    public function testGetCommentCount()
    {
        $this->becomeUser('User2');

        $count = Comment::GetCommentCount(Post::class, 11);
        $this->assertEquals(0, $count);

        Comment::flushCommentCache(Post::class, 11);

        (new Comment([
            'message' => 'Test comment1',
            'object_model' => Post::class,
            'object_id' => 11,
        ]))->save();

        (new Comment([
            'message' => 'Test comment2',
            'object_model' => Post::class,
            'object_id' => 11,
        ]))->save();

        (new Comment([
            'message' => 'Test comment3',
            'object_model' => Post::class,
            'object_id' => 11,
        ]))->save();

        $count = Comment::GetCommentCount(Post::class, 11);
        $this->assertEquals(3, $count);
    }

    public function testNewCommentLiveEventGoesToTheContentContainer()
    {
        // Post 11 is a private Post in Space 2 (space id 2, contentcontainer id 5)
        $this->becomeUser('User2');

        $comment = new Comment([
            'message' => 'User2 comment!',
            'object_model' => Post::class,
            'object_id' => 11,
        ]);
        $this->assertTrue($comment->save());

        $live = Live::find()->orderBy(['id' => SORT_DESC])->one();
        $this->assertInstanceOf(NewCommentLive::class, unserialize($live->serialized_data));
        $this->assertEquals($comment->content->contentcontainer_id, $live->contentcontainer_id);
    }
}
