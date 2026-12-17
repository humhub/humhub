<?php

declare(strict_types=1);

namespace humhub\modules\user\tests\codeception\unit;

use humhub\modules\notification\components\NotificationContext;
use humhub\modules\notification\targets\MailTarget;
use humhub\modules\notification\components\NotificationBlock;
use humhub\modules\comment\models\Comment;
use humhub\modules\content\models\ContentContainerBlockedUsers;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Mentioning;
use humhub\modules\user\models\User;
use humhub\modules\notification\components\NotificationManager;
use humhub\modules\notification\models\Notification;
use humhub\modules\user\notifications\MentionedNotification;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Exception;

class MentionTest extends HumHubDbTestCase
{
    /**
     * @throws Exception
     */
    public function testPostMention(): void
    {
        $this->becomeUser('User2');
        $space = Space::findOne(['id' => 1]);

        $post = new Post(['message' => ' [url](mention:01e50e0d-82cd-41fc-8b0c-552392f5839c "url")']);
        $post->content->container = $space;
        $post->save();

        RichText::postProcess($post->message, $post);

        $this->assertHasNotification(MentionedNotification::class, $post);
        $this->assertMailSent(1);

        $notification = NotificationManager::load(Notification::findOne(['class' => MentionedNotification::class, 'user_id' => 1]));
        $this->assertStringContainsString('mentioned you in Post', $notification->asWeb());
        $this->assertStringContainsString('just mentioned you in Post "', $notification->asMailSubject());
        $this->assertSame($post->content->getUrl(), $notification->getUrl());
    }

    public function testMentionOfUserWhoBlockedTheAuthor(): void
    {
        // User2 blocks User1, as on the privacy settings page: the block list is no fixture, and an earlier test
        // (e.g. the BlockUsersCest acceptance test) may have left the same entry behind
        $this->becomeUser('User2');
        $blockingUser = Yii::$app->user->getIdentity();
        $blockedUser = User::findOne(['username' => 'User1']);
        ContentContainerBlockedUsers::updateByContainer($blockingUser, [$blockedUser->guid]);
        $this->assertTrue($blockingUser->isBlockedForUser($blockedUser));

        try {
            // User1 mentions User2 and Admin on the own profile
            $this->becomeUser('User1');
            $post = new Post(Yii::$app->user->getIdentity(), [
                'message' => 'Hi [url](mention:01e50e0d-82cd-41fc-8b0c-552392f5839e "url") and [url](mention:01e50e0d-82cd-41fc-8b0c-552392f5839c "url")',
            ]);
            $this->assertTrue($post->save());

            // The user who blocked the author is neither mentioned nor made a follower of the post
            $this->assertFalse(Mentioning::find()->where(['object_model' => Post::class, 'object_id' => $post->id, 'user_id' => 3])->exists());
            $this->assertFalse($post->isFollowedByUser(3));

            // Other users are still mentioned
            $this->assertTrue(Mentioning::find()->where(['object_model' => Post::class, 'object_id' => $post->id, 'user_id' => 1])->exists());
            $this->assertTrue($post->isFollowedByUser(1));
        } finally {
            $blockedUser->unblockForUser($blockingUser);
        }
    }

    public function testMentionAuthor(): void
    {
        $this->becomeUser('User2');

        // Mention Admin in Space 1 (Admin is author of post)
        $comment = new Comment([
            'message' => 'Hi [url](mention:01e50e0d-82cd-41fc-8b0c-552392f5839c "url")',
            'content_id' => 7,
        ]);

        $comment->save();

        $this->assertHasNotification(MentionedNotification::class, $comment);

        // We expect only the Mentioned mail
        $this->assertMailSent(1);
    }

    public function testMentionNonAuthor(): void
    {
        $this->becomeUser('User2');

        // Mention User1 in post
        $comment = new Comment([
            'message' => 'Hi [url](mention:01e50e0d-82cd-41fc-8b0c-552392f5839d "url")',
            'content_id' => 7,
        ]);

        $comment->save();

        $this->assertHasNotification(MentionedNotification::class, $comment);

        // Commented mail for Admin and Mentioned mail for User1
        $this->assertMailSent(2);
    }

    public function testMentionInACommentIsAboutTheComment(): void
    {
        $this->becomeUser('User2');

        // Mention User1 in a comment
        $comment = new Comment([
            'message' => 'Hi [url](mention:01e50e0d-82cd-41fc-8b0c-552392f5839d "url")',
            'content_id' => 7,
        ]);
        $this->assertTrue($comment->save());

        $this->assertHasNotification(MentionedNotification::class, $comment, 3, 2);

        $record = Notification::findOne(['class' => MentionedNotification::class, 'user_id' => 2]);
        $this->assertSame(7, (int)$record->content_id);
        $this->assertNull($record->seen_at);
        $this->assertSame(1, (int)$record->listed);

        $notification = NotificationManager::load($record);
        $this->assertSame(User::findOne(['id' => 3])->displayName . ' mentioned you in a Comment.', $notification->asRedactedText());
        $blocks = $notification->getBlocks(new NotificationContext(MailTarget::ID));
        $this->assertCount(2, $blocks);
        $this->assertSame(NotificationBlock::TYPE_CONTENT_PREVIEW, $blocks[0]->getType());
        $this->assertEquals(NotificationBlock::button('View online', $notification->getEntryUrl()), $blocks[1]);
        $mailRecord = $blocks[0]->getRecord();
        $this->assertInstanceOf(Comment::class, $mailRecord);
        $this->assertSame((int)$comment->id, (int)$mailRecord->id);
        $this->assertSame($comment->getUrl(), $notification->getUrl());
        $this->assertStringContainsString('mentioned you in Comment', $notification->asWeb());
        $this->assertStringContainsString('just mentioned you in Comment "Hi', $notification->asMailSubject());
    }
}
