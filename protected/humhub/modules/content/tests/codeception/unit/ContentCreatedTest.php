<?php

declare(strict_types=1);

namespace tests\codeception\unit;

use humhub\modules\activity\models\Activity;
use humhub\modules\content\activities\ContentCreatedActivity;
use humhub\modules\content\helpers\StreamHelper;
use humhub\modules\content\models\Content;
use humhub\modules\content\notifications\ContentCreatedNotification;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\components\NotificationBlock;
use humhub\modules\notification\components\NotificationCategory;
use humhub\modules\notification\components\NotificationContext;
use humhub\modules\notification\components\NotificationManager;
use humhub\modules\notification\components\NotificationSet;
use humhub\modules\notification\models\Notification;
use humhub\modules\notification\services\NotificationSettingsService;
use humhub\modules\notification\targets\MailTarget;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use humhub\modules\user\notifications\MentionedNotification;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class ContentCreatedTest extends HumHubDbTestCase
{
    /**
     * Test CreateContent notification for a space follower with send_notification setting (see user_follow fixture)
     */
    public function testFollowContentNotification(): void
    {
        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        // Note Admin is following Space2 so we expect one notification mail.
        $this->assertMailSent(1);
    }

    /**
     * The profile visibility is relative to the author (User2 is not an admin),
     * it must not prevent a space follower from being notified.
     */
    public function testHiddenFollowerContentNotification(): void
    {
        User::updateAll(['visibility' => User::VISIBILITY_HIDDEN], ['id' => 1]);

        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        // Admin is following Space2 so we expect one notification mail.
        $this->assertMailSent(1);
    }

    /**
     * Same for a follower of a user profile.
     */
    public function testHiddenFollowerProfileContentNotification(): void
    {
        // Admin follows the profile of User2
        $this->assertTrue(User::findOne(['id' => 3])->follow(1, true));
        User::updateAll(['visibility' => User::VISIBILITY_HIDDEN], ['id' => 1]);

        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(User::findOne(['id' => 3]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $this->assertTrue($post->save());

        $this->assertEqualsNotificationCount(1, ContentCreatedNotification::class, $post, 3, 1);
    }

    public function testSilentContentCreation(): void
    {
        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->silentContentCreation = true;
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        // Note Admin is following Space2 so we expect one notification mail.
        $this->assertMailSent(0);
    }

    /**
     * Disable mail notifications for a follower.
     */
    public function testFollowerDisableMailNotification(): void
    {
        // Admin is following space
        $admin = User::findOne(['id' => 1]);

        // Disable $user1 notification settings.
        $this->disableContentMails($admin);

        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        $this->assertMailSent(0);
    }

    /**
     * Test the notifyUsersOfNewContent field when creating new content.
     */
    public function testNotifyUsersOfNewContent(): void
    {
        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        // Add User1
        $post->content->notifyUsersOfNewContent = [User::findOne(['id' => 2])];
        $post->save();

        // We expect two notification mails one for following User1 and one for notifyUserOfNewContent User3.
        $this->assertMailSent(2);
    }

    /**
     * A follower who is also picked in the content form gets one notification, with the wording
     * of the explicit notification.
     */
    public function testExplicitlyNotifiedUserGetsOneNotificationWithTheExplicitWording(): void
    {
        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        // Admin follows Space 2
        $post->content->notifyUsersOfNewContent = [User::findOne(['id' => 1])];
        $this->assertTrue($post->save());

        $this->assertEqualsNotificationCount(1, ContentCreatedNotification::class, $post, null, 1);

        $record = Notification::findOne(['class' => ContentCreatedNotification::class, 'user_id' => 1]);
        $notification = NotificationManager::load($record);
        $this->assertTrue($notification->payload['explicit']);
        $this->assertStringContainsString('notifies you about', $notification->asMailSubject());
        $this->assertStringContainsString('Space 2', $notification->asMailSubject());
        $this->assertMailSent(1);
    }

    /**
     * A follower who is mentioned in the new content gets the mention only.
     */
    public function testMentionedUserGetsNoContentCreatedNotification(): void
    {
        $this->becomeUser('User2');

        // Admin follows Space 2 and is mentioned
        $post = $this->createPost('[](mention:' . User::findOne(['id' => 1])->guid . ') MyTestContent');

        $this->assertEqualsNotificationCount(1, MentionedNotification::class, $post, null, 1);
        $this->assertHasNoNotification(ContentCreatedNotification::class, $post, null, 1);
        $this->assertMailSent(1);
    }

    /**
     * The same for a user picked in the content form.
     */
    public function testMentionedUserPickedInTheFormGetsNoContentCreatedNotification(): void
    {
        $this->becomeUser('User2');

        $post = $this->createPost('[](mention:' . User::findOne(['id' => 1])->guid . ') MyTestContent', [User::findOne(['id' => 1])]);

        $this->assertEqualsNotificationCount(1, MentionedNotification::class, $post, null, 1);
        $this->assertHasNoNotification(ContentCreatedNotification::class, $post, null, 1);
    }

    /**
     * A mention created after the record was saved - the code that saves the content processes its rich text
     * itself, e.g. the tasks - is notified on its own: the mentioned user gets the "created" notification, too.
     */
    public function testMentionAfterTheRecordWasSavedIsNotifiedSeparately(): void
    {
        $this->becomeUser('User2');
        $admin = User::findOne(['id' => 1]);

        $post = $this->createPost('Nobody is mentioned while saving');
        RichText::postProcess('[](mention:' . $admin->guid . ') mentioned later', $post);

        $this->assertEqualsNotificationCount(1, MentionedNotification::class, $post, null, 1);
        $this->assertEqualsNotificationCount(1, ContentCreatedNotification::class, $post, null, 1);
    }

    /**
     * Content published later (e.g. a draft) is notified when it is published, and the mentioned
     * users still get the mention only.
     */
    public function testMentionedUserOfAPublishedDraftGetsNoContentCreatedNotification(): void
    {
        $this->becomeUser('User2');

        $post = $this->createPost('[](mention:' . User::findOne(['id' => 1])->guid . ') MyTestContent', [], Content::STATE_DRAFT);
        $this->assertHasNoNotification(MentionedNotification::class, $post, null, 1);
        $this->assertHasNoNotification(ContentCreatedNotification::class, $post, null, 1);

        $this->assertTrue($post->content->getStateService()->publish());

        $this->assertEqualsNotificationCount(1, MentionedNotification::class, $post, null, 1);
        $this->assertHasNoNotification(ContentCreatedNotification::class, $post, null, 1);
    }

    /**
     * Only the mentioned ones are left out: the other follower is notified as before.
     */
    public function testContentWithoutMentionStillNotifiesTheFollower(): void
    {
        $this->becomeUser('User2');

        $post = $this->createPost('MyTestContent');

        $this->assertHasNoNotification(MentionedNotification::class, $post, null, 1);
        $this->assertEqualsNotificationCount(1, ContentCreatedNotification::class, $post, null, 1);
    }

    /**
     * A record without a content row gets it when it is updated, outside of `insert()`: the follower is
     * notified then, too.
     */
    public function testRecordGettingItsContentOnUpdateNotifiesTheFollower(): void
    {
        $this->becomeUser('User2');

        Yii::$app->db->createCommand()->insert(Post::tableName(), ['message' => 'MyTestContent'])->execute();
        $post = Post::findOne(['id' => (int)Yii::$app->db->getLastInsertID()]);
        $this->assertTrue($post->content->isNewRecord);

        $post->content->setContainer(Space::findOne(['id' => 2]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $this->assertTrue($post->save());

        $this->assertFalse($post->content->isNewRecord);
        $this->assertEqualsNotificationCount(1, ContentCreatedNotification::class, $post, null, 1);
    }

    public function testPostOnTheRecipientsProfileHasTheProfileWording(): void
    {
        // post 2: a post on Admin's profile, here by User1
        $notification = NotificationManager::fromRecord($this->createRecord(1, 2, Post::findOne(['id' => 2])));

        $this->assertStringContainsString('posted on your profile', $notification->asWeb());
        $this->assertStringContainsString('just wrote', $notification->asMailSubject());
    }

    public function testExplicitSubjectWithoutSpace(): void
    {
        $record = $this->createRecord(2, 1, Post::findOne(['id' => 2]), ['explicit' => true]);
        $subject = NotificationManager::fromRecord($record)->asMailSubject();

        $this->assertStringContainsString('notifies you about', $subject);
        $this->assertStringNotContainsString(' in ', $subject);
    }

    public function testGroupedSentenceAndSubject(): void
    {
        $first = $this->createRecord(2, 1, Post::findOne(['id' => 1]));
        $second = $this->createRecord(2, 1, Post::findOne(['id' => 2]));
        Notification::updateAll(['grouping_key' => $second->id], ['id' => [$first->id, $second->id]]);

        $row = Notification::find()->forUser(2)->grouped()->andWhere(['notification.class' => ContentCreatedNotification::class])->one();
        $notification = NotificationManager::load($row);
        $name = User::findOne(['id' => 1])->displayName;

        $this->assertSame(2, $notification->groupCount);
        $this->assertStringContainsString('created 2 new entries.', $notification->asWeb());
        $this->assertSame($name . ' created 2 new entries.', $notification->asMailSubject());
    }

    /**
     * Several new entries have no single content to show or to link: the mail has only the "View online"
     * button, which leads to the stream of the container.
     */
    public function testGroupedNotificationLeadsToTheContainerWithoutPreview(): void
    {
        $first = $this->createRecord(2, 1, Post::findOne(['id' => 1]));
        $second = $this->createRecord(2, 1, Post::findOne(['id' => 2]));
        Notification::updateAll(['grouping_key' => $second->id], ['id' => [$first->id, $second->id]]);

        $row = Notification::find()->forUser(2)->grouped()->andWhere(['notification.class' => ContentCreatedNotification::class])->one();
        $notification = NotificationManager::load($row);
        $container = Post::findOne(['id' => 2])->content->container;

        $this->assertSame(2, $notification->groupCount);
        $this->assertSame(StreamHelper::createUrl($container), $notification->getUrl());
        $this->assertSame(StreamHelper::createUrl($container, [], true), $notification->getUrl(true));
        $this->assertEquals(
            [NotificationBlock::button('View online', $notification->getEntryUrl())],
            $notification->getRenderedBlocks(new NotificationContext(MailTarget::ID)),
        );
    }

    /**
     * A single new entry is unchanged: the preview of the content and a link to it.
     */
    public function testSingleNotificationLinksToTheContentWithPreview(): void
    {
        $post = Post::findOne(['id' => 1]);
        $notification = NotificationManager::fromRecord($this->createRecord(2, 1, $post));

        $this->assertSame(1, $notification->groupCount);
        $this->assertSame($post->content->getUrl(), $notification->getUrl());
        $this->assertEquals(
            [NotificationBlock::contentPreview($post), NotificationBlock::button('View online', $notification->getEntryUrl())],
            $notification->getBlocks(new NotificationContext(MailTarget::ID)),
        );
    }

    /**
     * The link of the mail and of the web list, `notification/entry`, knows the group, so it redirects
     * to the container, whichever member of the group it names.
     */
    public function testEntryOfAGroupRedirectsToTheContainer(): void
    {
        $first = $this->createRecord(2, 1, Post::findOne(['id' => 1]));
        $second = $this->createRecord(2, 1, Post::findOne(['id' => 2]));
        Notification::updateAll(['grouping_key' => $second->id], ['id' => [$first->id, $second->id]]);
        $container = Post::findOne(['id' => 2])->content->container;

        $this->becomeUser('User1');

        foreach ([$second, $first] as $record) {
            $response = Yii::$app->runAction('notification/entry/index', ['id' => $record->id]);
            $this->assertSame(StreamHelper::createUrl($container, [], true), $response->headers->get('Location'));
        }
    }

    /**
     * Check that space follower are not notified about private content.
     */
    public function testExcludeFollowerForPrivateCotnentNotification(): void
    {
        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 2]));
        // Add User1
        $post->content->notifyUsersOfNewContent = [User::findOne(['id' => 2])];
        $post->content->visibility = Content::VISIBILITY_PRIVATE;
        $post->save();

        // We expect two notification mails one for following User1 and one for notifyUserOfNewContent User3.
        $this->assertMailSent(1);
    }

    /**
     * Make sure we do not send duplicate notification if we set an space follower again as notifyUserofNewContent.
     */
    public function testNotifyDuplicatedUser(): void
    {
        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        // Add an already following user again in the notifyUser field.
        $post->content->notifyUsersOfNewContent = [User::findOne(['id' => 1])];
        $post->save();

        // We only one notification
        $this->assertMailSent(1);
    }

    /**
     * Check that unauthorized explicit notify users are excluded for private profile content.
     */
    public function testExcludeUnauthorizedExplicitNotifyUserOnPrivateProfileContent(): void
    {
        $this->becomeUser('Admin');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(User::findOne(['id' => 1]));
        $post->content->visibility = Content::VISIBILITY_PRIVATE;
        $post->content->notifyUsersOfNewContent = [User::findOne(['id' => 4])];
        $this->assertTrue($post->save());

        $this->assertMailSent(0);
        $this->assertHasNoNotification(ContentCreatedNotification::class, $post, null, 4);
    }

    /**
     * Check that notification preview is suppressed for unauthorized recipients.
     */
    public function testSuppressPreviewForUnauthorizedRecipient(): void
    {
        $this->becomeUser('Admin');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(User::findOne(['id' => 1]));
        $post->content->visibility = Content::VISIBILITY_PRIVATE;
        $this->assertTrue($post->save());

        $recipient = User::findOne(['id' => 4]);
        ContentCreatedNotification::send($recipient, $post, User::findOne(['id' => 1]));

        $this->assertHasNoNotification(ContentCreatedNotification::class, $post, null, $recipient->id);
    }

    /**
     * Check the sending of notifications for space_members with active send_notifications setting.
     */
    public function testSpaceMemberNotification(): void
    {
        $this->becomeUser('User3');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 3]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        $this->assertMailSent(1);
    }

    /**
     * Make sure the originator of a new content does not receive a notification himself.
     */
    public function testDontSendNotificationToOriginator(): void
    {
        $this->becomeUser('User1');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 3]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        $this->assertMailSent(0);
    }

    /**
     * Test the deactivation of the mail target for new content.
     */
    public function testDeactivateMailNotificationAsSpaceMember(): void
    {
        $this->becomeUser('User3');

        // Disable $user1 notification settings.
        $this->disableContentMails(User::findOne(['id' => 2]));

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 3]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        $this->assertMailSent(0);
    }

    /**
     * Admin and User2 are member of Space1 -> Space1 is set to default notification space.
     * After User2 posts new content Admin user should automatically be notified.
     */
    public function testDefaultSpaceFollowPrivatePostNotification(): void
    {
        $this->becomeUser('User2');

        Yii::$app->notification->setSpaces(['5396d499-20d6-4233-800b-c6c86e5fa34a']);
        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 1]));
        $post->content->visibility = Content::VISIBILITY_PRIVATE;
        $post->save();

        // Note Admin is following Space2 so we expect one notification mail.
        $this->assertMailSent(1);
    }

    /**
     * Admin and User2 are member of Space1 -> Space1 is set to default notification space.
     * Admin explicitly removes the default notification space.
     */
    public function testExplicitlyDisableDefaultNotificationSpace(): void
    {
        $this->becomeUser('Admin');

        Yii::$app->notification->setSpaces(['5396d499-20d6-4233-800b-c6c86e5fa34a']);

        // Saving the settings page without spaces
        $this->saveWithoutSpaces(User::findOne(['id' => 1]));

        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 1]));
        $post->content->visibility = Content::VISIBILITY_PRIVATE;
        $post->save();

        // Note Admin is following Space2 so we expect one notification mail.
        $this->assertMailSent(0);
    }

    /**
     * After User2 posts new public post Admin all other users should be notified.
     */
    public function testDefaultSpaceFollowPublicPostNotification(): void
    {
        $this->becomeUser('User2');

        Yii::$app->notification->setSpaces(['5396d499-20d6-4233-800b-c6c86e5fa34a']);
        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 1]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        // Note Admin is following Space2 so we expect one notification mail.
        $this->assertMailSent(4);
    }

    /**
     * Disable space as member and post public content.
     */
    public function testExplicitlyDisableDefaultNotificationPublicMember(): void
    {
        $this->becomeUser('Admin');

        Yii::$app->notification->setSpaces(['5396d499-20d6-4233-800b-c6c86e5fa34a']);

        // Saving the settings page without spaces
        $this->saveWithoutSpaces(User::findOne(['id' => 1]));

        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 1]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        // Note Admin is following Space2 so we expect one notification mail.
        $this->assertMailSent(3);
    }

    /**
     * Disable space as member and post public content.
     */
    public function testExplicitlyDisableDefaultNotificationPublic(): void
    {
        $this->becomeUser('User1');

        Yii::$app->notification->setSpaces(['5396d499-20d6-4233-800b-c6c86e5fa34a']);

        // Saving the settings page without spaces
        $this->saveWithoutSpaces(User::findOne(['id' => 2]));

        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 1]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        // Note Admin is following Space2 so we expect one notification mail.
        $this->assertMailSent(3);
    }

    /**
     * Disable space as member and post public content.
     */
    public function testExplicitlyDisableDefaultNotificationPublic2(): void
    {
        $this->becomeUser('User1');

        Yii::$app->notification->setSpaces(['5396d499-20d6-4233-800b-c6c86e5fa34a']);

        // Saving the settings page without spaces
        $this->saveWithoutSpaces(User::findOne(['id' => 2]));

        $this->becomeUser('Admin');

        Yii::$app->notification->setSpaces(['5396d499-20d6-4233-800b-c6c86e5fa34a']);

        // Saving the settings page without spaces
        $this->saveWithoutSpaces(User::findOne(['id' => 1]));

        $this->becomeUser('User2');

        $post = new Post(['message' => 'MyTestContent']);
        $post->content->setContainer(Space::findOne(['id' => 1]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->save();

        // Note Admin is following Space2 so we expect one notification mail.
        $this->assertMailSent(2);
    }

    public function testFirstPublicationRanksRoleBeforeMentionAndNewContent(): void
    {
        $this->becomeUser('User2');
        $recipient = User::findOne(1);
        $mention = '[](mention:' . $recipient->guid . ')';
        $settings = new NotificationSettingsService($recipient);

        foreach (Yii::$app->notification->getTargets($recipient) as $target) {
            $settings->setCategory($target, PublicationRoleNotification::category(), true);
        }
        $this->assertPublicationNotifications($this->createRolePost($mention), [PublicationRoleNotification::class]);

        foreach (Yii::$app->notification->getTargets($recipient) as $target) {
            $settings->setCategory($target, PublicationRoleNotification::category(), false);
        }
        $this->assertPublicationNotifications($this->createRolePost($mention), [MentionedNotification::class]);
        $this->assertPublicationNotifications($this->createRolePost('No mention'), [ContentCreatedNotification::class]);
    }

    public function testMutedScheduledContentAddsRoleNotificationsOnlyOnFirstPublication(): void
    {
        $this->becomeUser('User2');
        $post = $this->createRolePost('No mention', Content::STATE_SCHEDULED, true);
        $this->assertPublicationNotifications($post, []);

        $this->assertTrue($post->content->getStateService()->publish());
        $this->assertPublicationNotifications($post, [PublicationRoleNotification::class]);

        $this->assertTrue($post->content->getStateService()->update(Content::STATE_DELETED));
        $this->assertTrue($post->content->getStateService()->publish());
        $this->assertPublicationNotifications($post, [PublicationRoleNotification::class]);
    }

    /**
     * A deleted content that was never published (e.g. a draft) is published when it is restored: it is not
     * announced, like any restored content.
     */
    public function testRestoredDraftIsNotAnnounced(): void
    {
        $this->becomeUser('User2');
        $post = $this->createRolePost('No mention', Content::STATE_DRAFT);
        $this->assertTrue($post->content->getStateService()->update(Content::STATE_DELETED));

        $this->assertTrue($post->content->getStateService()->publish());

        $this->assertPublicationNotifications($post, []);
        $this->assertSame(0, (int)Activity::find()->where([
            'class' => ContentCreatedActivity::class,
            'content_id' => $post->content->id,
        ])->count());
    }

    private function createRolePost(string $message, int $state = Content::STATE_PUBLISHED, bool $silent = false): Post
    {
        $post = new PostWithPublicationRole(Space::findOne(2), Content::VISIBILITY_PUBLIC, ['message' => $message]);
        $post->silentContentCreation = $silent;
        $post->content->state = $state;
        $this->assertTrue($post->save());

        return $post;
    }

    /**
     * @param string[] $classes
     */
    private function assertPublicationNotifications(Post $post, array $classes): void
    {
        $this->assertSame($classes, Notification::find()
            ->select('class')
            ->where(['content_id' => $post->content->id, 'user_id' => 1])
            ->column());
    }

    /**
     * Creates a public post in Space 2.
     *
     * @param User[] $notifyUsers users picked in the content form
     */
    private function createPost(string $message, array $notifyUsers = [], ?int $state = null): Post
    {
        $post = new Post(['message' => $message]);
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $post->content->visibility = Content::VISIBILITY_PUBLIC;
        $post->content->notifyUsersOfNewContent = $notifyUsers;
        if ($state !== null) {
            $post->content->state = $state;
        }
        $this->assertTrue($post->save());

        return $post;
    }

    /**
     * What saving the settings page with no space selected does.
     */
    private function saveWithoutSpaces(User $user): void
    {
        $this->assertSame([], (new NotificationSettingsService($user))->fromArray(['spaces' => []]));
    }

    private function disableContentMails(User $user): void
    {
        (new NotificationSettingsService($user))->setCategory(
            Yii::$app->notification->getTarget('email'),
            NotificationCategory::content(),
            false,
        );
    }

    /**
     * @param array<string, bool> $payload
     */
    private function createRecord(int $userId, int $originatorId, Post $post, array $payload = []): Notification
    {
        $record = new Notification([
            'class' => ContentCreatedNotification::class,
            'user_id' => $userId,
            'originator_id' => $originatorId,
            'content_id' => $post->content->id,
            'contentcontainer_id' => $post->content->contentcontainer_id,
            'payload' => $payload,
        ]);
        $this->assertTrue($record->save());

        return $record;
    }
}

final class PostWithPublicationRole extends Post
{
    public function addNewContentNotifications(NotificationSet $set): void
    {
        $set->add(PublicationRoleNotification::class, [1], dedupe: false);
    }
}

final class PublicationRoleNotification extends BaseNotification
{
    public static function category(): NotificationCategory
    {
        return NotificationCategory::social();
    }

    protected function getMessage(array $params): string
    {
        return 'Publication role';
    }
}
