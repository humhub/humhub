<?php

namespace tests\codeception\unit\modules\comment\components;

use humhub\models\RecordMap;
use humhub\modules\activity\models\Activity;
use humhub\modules\comment\live\NewComment as NewCommentLive;
use humhub\modules\comment\notifications\NewComment;
use humhub\modules\comment\services\CommentListService;
use humhub\modules\live\models\Live;
use humhub\modules\notification\models\Notification;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Codeception\Specify;
use humhub\modules\post\models\Post;
use humhub\modules\comment\models\Comment;
use humhub\modules\space\models\Space;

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
            'content_id' => 11,
        ]);

        $comment->save();

        $this->assertMailSent(1);
        $this->assertEqualsLastEmailSubject('Sara Tester commented post "User 2 Space 2 Post Private" in Space Space 2');
        $this->assertNotEmpty($comment->id);
        $this->assertNotEmpty($comment->content->getPolymorphicRelation()->getFollowersWithNotificationQuery());

        $this->assertNotNull(Activity::findOne(['content_addon_record_id' => RecordMap::getId($comment)]));
        $this->assertNotNull(Notification::findOne(['source_class' => Comment::class, 'source_pk' => $comment->id]));
    }

    public function testNewCommentLiveEventGoesToTheContentContainer()
    {
        // Post 11 is a private Post in Space 2 (space id 2, contentcontainer id 5)
        $this->becomeUser('User2');

        $comment = new Comment([
            'message' => 'User2 comment!',
            'content_id' => 11,
        ]);
        $this->assertTrue($comment->save());

        $live = Live::find()->orderBy(['id' => SORT_DESC])->one();
        $this->assertInstanceOf(NewCommentLive::class, unserialize($live->serialized_data));
        $this->assertEquals($comment->content->contentcontainer_id, $live->contentcontainer_id);
    }

    public function testHiddenFollowerIsNotifiedOfNewComment()
    {
        Space::findOne(['id' => 2])->addMember(1, 1, true);

        // The profile visibility is relative to the commenter (User2 is not an admin),
        // it must not prevent the follower from being notified
        User::updateAll(['visibility' => User::VISIBILITY_HIDDEN], ['id' => 1]);

        $this->becomeUser('User2');

        $comment = new Comment([
            'message' => 'User2 comment!',
            'content_id' => 11,
        ]);
        $comment->save();

        $this->assertMailSent(1);
        $this->assertNotNull(Notification::findOne(['source_class' => Comment::class, 'source_pk' => $comment->id, 'user_id' => 1]));
    }

    public function testReplyToReplyIsAttachedToTopLevelComment()
    {
        $this->becomeUser('User2');

        $root = new Comment(['message' => 'Root comment', 'content_id' => 11]);
        $this->assertTrue($root->save());
        $reply = new Comment(['message' => 'Reply', 'content_id' => 11, 'parent_comment_id' => $root->id]);
        $this->assertTrue($reply->save());
        $this->assertEquals($root->id, Comment::findOne(['id' => $reply->id])->parent_comment_id);

        // Only one level of replies is supported, a reply to a reply belongs to the top level comment
        $replyToReply = new Comment(['message' => 'Reply to reply', 'content_id' => 11, 'parent_comment_id' => $reply->id]);
        $this->assertTrue($replyToReply->save());
        $this->assertEquals($root->id, Comment::findOne(['id' => $replyToReply->id])->parent_comment_id);
        $this->assertEquals(0, Comment::findOne(['id' => $reply->id])->getChildCount());

        // Also below a deeper chain that was stored before
        Comment::updateAll(['parent_comment_id' => $reply->id], ['id' => $replyToReply->id]);
        $replyInChain = new Comment(['message' => 'Reply in chain', 'content_id' => 11, 'parent_comment_id' => $replyToReply->id]);
        $this->assertTrue($replyInChain->save());
        $this->assertEquals($root->id, Comment::findOne(['id' => $replyInChain->id])->parent_comment_id);
    }

    public function testDeleteUser()
    {
        $this->becomeUser('User2');

        $comment = new Comment([
            'message' => 'User2 comment!',
            'content_id' => 11,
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
            'content_id' => 11,
        ]);

        $comment->save();

        $post = Post::findOne(['id' => 11]);
        $post->hardDelete();

        $this->assertNull(Comment::findOne(['id' => $comment->id]));
    }

    public function testNotificationHtmlForPostWithoutText()
    {
        $this->becomeUser('User2');

        $post = Post::findOne(['id' => 11]);
        $post->updateAttributes(['message' => '']);

        $comment = new Comment([
            'message' => 'User2 comment!',
            'content_id' => 11,
        ]);
        $comment->save();

        $html = NewComment::instance()->from(User::findOne(['id' => 3]))->about($comment)->html();

        $this->assertStringNotContainsString('[Deleted]', $html);
        $this->assertStringEndsWith('commented post.', $html);
    }

    public function testNotificationHtmlForDeletedRecord()
    {
        $this->becomeUser('User2');

        $comment = new Comment([
            'message' => 'User2 comment!',
            'content_id' => 11,
        ]);
        $comment->save();

        // Simulate an orphaned content record by removing the underlying post without cleanup
        Post::deleteAll(['id' => 11]);
        $comment = Comment::findOne(['id' => $comment->id]);

        $html = NewComment::instance()->from(User::findOne(['id' => 3]))->about($comment)->html();

        $this->assertStringContainsString('[Deleted]', $html);
    }

    public function testGetCommentLimited()
    {
        $this->becomeUser('User2');

        (new Comment([
            'message' => 'Test comment1',
            'content_id' => 11,
        ]))->save();

        (new Comment([
            'message' => 'Test comment2',
            'content_id' => 11,
        ]))->save();

        (new Comment([
            'message' => 'Test comment3',
            'content_id' => 11,
        ]))->save();

        // A single comment beyond the limit is included directly instead of
        // being hidden behind a "Show previous 1 comments" link
        $comments = CommentListService::create(Post::findOne(['id' => 11]))->getLimited(2);
        $this->assertCount(3, $comments);
        $this->assertEquals('Test comment1', $comments[0]->message);
        $this->assertEquals('Test comment3', $comments[2]->message);

        (new Comment([
            'message' => 'Test comment4',
            'content_id' => 11,
        ]))->save();

        // With two comments beyond the limit the list is cut to the limit
        $comments = CommentListService::create(Post::findOne(['id' => 11]))->getLimited(2);
        $this->assertCount(2, $comments);
        $this->assertEquals('Test comment3', $comments[0]->message);
        $this->assertEquals('Test comment4', $comments[1]->message);

    }

    public function testGetSiblingsWithNegativeLimit()
    {
        $this->becomeUser('User2');

        for ($i = 1; $i <= 5; $i++) {
            $this->assertTrue((new Comment(['message' => 'Test comment' . $i, 'content_id' => 11]))->save());
        }

        // A negative limit must not remove the LIMIT of the query and load all comments
        $service = CommentListService::create(Post::findOne(['id' => 11]));
        $this->assertCount(0, $service->getSiblings(0, -3));
        $this->assertCount(0, $service->getSiblings(0, -3, CommentListService::LIST_DIR_NEXT));
        $this->assertCount(2, $service->getSiblings(0, 2));
    }

    public function testGetCommentLimitedWithHighlightedComment()
    {
        $this->becomeUser('User2');

        ($commentA = new Comment([
            'message' => 'Test comment A',
            'content_id' => 11,
        ]))->save();

        ($commentB = new Comment([
            'message' => 'Test comment B',
            'content_id' => 11,
        ]))->save();

        $post = Post::findOne(['id' => 11]);

        // Permalink of the older comment A must also include the newer comment B
        $comments = CommentListService::create($post)->getLimited(2, $commentA->id);
        $this->assertCount(2, $comments);
        $this->assertEquals('Test comment A', $comments[0]->message);
        $this->assertEquals('Test comment B', $comments[1]->message);

        // Permalink of the newest comment B must also include the older comment A
        $comments = CommentListService::create($post)->getLimited(2, $commentB->id);
        $this->assertCount(2, $comments);
        $this->assertEquals('Test comment A', $comments[0]->message);
        $this->assertEquals('Test comment B', $comments[1]->message);
    }

    public function testGetCommentCount()
    {
        $this->becomeUser('User2');

        $count = CommentListService::create(Post::findOne(['id' => 11]))->getCount();
        $this->assertEquals(0, $count);

        (new Comment([
            'message' => 'Test comment1',
            'content_id' => 11,
        ]))->save();

        ($comment2 = new Comment([
            'message' => 'Test comment2',
            'content_id' => 11,
        ]))->save();

        $count = CommentListService::create(Post::findOne(['id' => 11]))->getCount();
        $this->assertEquals(2, $count);

        (new Comment([
            'message' => 'Test comment2b',
            'content_id' => 11,
            'parent_comment_id' => $comment2->id,
        ]))->save();

        (new Comment([
            'message' => 'Test comment3',
            'content_id' => 11,
        ]))->save();

        // The content count includes the sub comment
        $count = CommentListService::create(Post::findOne(['id' => 11]))->getCount();
        $this->assertEquals(4, $count);

        $count = CommentListService::create($comment2)->getCount();
        $this->assertEquals(1, $count);

    }

}
