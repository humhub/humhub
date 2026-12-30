<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\tests\codeception\unit;

use humhub\modules\comment\notifications\NewCommentNotification;
use humhub\modules\content\notifications\ContentCreatedNotification;
use humhub\modules\like\notifications\NewLikeNotification;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\components\NotificationManager;
use humhub\modules\notification\models\Notification;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\User;
use humhub\modules\user\notifications\FollowedNotification;
use tests\codeception\_support\HumHubDbTestCase;

/**
 * The single ICU messages of the core notifications whose sentence differs by grouping only.
 */
class CoreMessagesTest extends HumHubDbTestCase
{
    public $fixtureConfig = ['default'];

    public function testNewLike(): void
    {
        $this->assertStringStartsWith($this->displayName(2) . ' likes your ', $this->load(NewLikeNotification::class, [2])->asMailText());
        $grouped = $this->load(NewLikeNotification::class, [3, 2]);
        $this->assertStringStartsWith($this->displayName(2) . ' and ' . $this->displayName(3) . ' like your ', $grouped->asMailText());
        $this->assertStringStartsWith($this->displayName(2) . ' and ' . $this->displayName(3) . ' like your ', $grouped->asMailSubject());
        $this->assertStringStartsWith('<strong>', $grouped->asWeb());
        $this->assertStringContainsString(' like your ', $grouped->asWeb());

        // the sentences without content
        $this->assertSame($this->displayName(2) . ' likes your Post.', $this->load(NewLikeNotification::class, [2])->asRedactedText());
        $this->assertSame($this->displayName(2) . ' and ' . $this->displayName(3) . ' like your Post.', $grouped->asRedactedText());
    }

    public function testNewComment(): void
    {
        $this->assertStringStartsWith($this->displayName(2) . ' commented ', $this->load(NewCommentNotification::class, [2])->asMailText());
        $this->assertStringStartsWith(
            $this->displayName(2) . ' and ' . $this->displayName(3) . ' commented ',
            $this->load(NewCommentNotification::class, [3, 2])->asMailText(),
        );

        // the sentences without content; user 1 is the author of post 1
        $this->assertSame($this->displayName(2) . ' commented on your Post.', $this->load(NewCommentNotification::class, [2])->asRedactedText());
        $this->assertSame(
            '<strong>' . $this->displayName(2) . '</strong> and <strong>' . $this->displayName(3) . '</strong> commented on your Post.',
            $this->load(NewCommentNotification::class, [3, 2])->asRedactedHtml(),
        );
    }

    public function testFollowed(): void
    {
        $this->assertSame($this->displayName(2) . ' is now following you.', $this->load(FollowedNotification::class, [2], false)->asMailText());
        $this->assertSame(
            $this->displayName(2) . ' and ' . $this->displayName(3) . ' are now following you.',
            $this->load(FollowedNotification::class, [3, 2], false)->asMailText(),
        );
        $this->assertSame(
            $this->displayName(2) . ' and ' . $this->displayName(3) . ' are now following you.',
            $this->load(FollowedNotification::class, [3, 2], false)->asRedactedText(),
        );
    }

    public function testContentCreated(): void
    {
        $this->assertStringStartsWith($this->displayName(2) . ' created ', $this->load(ContentCreatedNotification::class, [2])->asMailText());
        $this->assertSame($this->displayName(2) . ' created 2 new entries.', $this->load(ContentCreatedNotification::class, [2, 2])->asMailText());

        $this->assertSame($this->displayName(2) . ' created a new Post.', $this->load(ContentCreatedNotification::class, [2])->asRedactedText());
        $this->assertSame($this->displayName(2) . ' created 2 new entries.', $this->load(ContentCreatedNotification::class, [2, 2])->asRedactedText());
    }

    public function testContentCreatedOnAProfileOrInASpace(): void
    {
        // post 1 is on the recipient's profile
        $this->assertSame($this->displayName(2) . ' posted on your profile.', $this->loadInContainer(Post::findOne(['id' => 1]))->asRedactedText());

        $spacePost = Post::find()->joinWith('content')->andWhere(['content.contentcontainer_id' => 4])->one();
        $notification = $this->loadInContainer($spacePost);
        $this->assertSame($this->displayName(2) . ' created a new Post.', $notification->asRedactedText());
        $this->assertStringContainsString('Space 1', $notification->asMailSubject());
    }

    /**
     * A notification about the post by user 2 to user 1, bound to the post's container.
     */
    private function loadInContainer(Post $post): BaseNotification
    {
        $record = new Notification([
            'class' => ContentCreatedNotification::class,
            'user_id' => 1,
            'originator_id' => 2,
            'content_id' => $post->content->id,
            'contentcontainer_id' => $post->content->contentcontainer_id,
        ]);
        $this->assertTrue($record->save());

        return NotificationManager::load($record);
    }

    private function displayName(int $userId): string
    {
        return User::findOne(['id' => $userId])->displayName;
    }

    /**
     * Notifications of the class to user 1 about post 1, one per originator in creation order,
     * grouped when more than one; the loaded group head.
     *
     * @param int[] $originatorIds
     */
    private function load(string $class, array $originatorIds, bool $withContent = true): BaseNotification
    {
        $content = Post::findOne(['id' => 1])->content;
        $ids = [];
        foreach ($originatorIds as $originatorId) {
            $record = new Notification([
                'class' => $class,
                'user_id' => 1,
                'originator_id' => $originatorId,
                'content_id' => $withContent ? $content->id : null,
            ]);
            $this->assertTrue($record->save());
            $ids[] = $record->id;
        }
        Notification::updateAll(['grouping_key' => end($ids)], ['id' => $ids]);

        return NotificationManager::load(
            Notification::find()->forUser(1)->grouped()->andWhere(['notification.grouping_key' => end($ids)])->one(),
        );
    }
}
