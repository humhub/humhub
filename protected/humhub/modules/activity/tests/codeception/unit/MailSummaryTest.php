<?php

declare(strict_types=1);

namespace humhub\modules\activity\tests\codeception\unit;

use Codeception\Module\Yii2;
use humhub\components\mail\Message;
use humhub\helpers\Html;
use humhub\models\RecordMap;
use humhub\modules\activity\components\MailSummary;
use humhub\modules\activity\components\MailSummaryProcessor;
use humhub\modules\activity\jobs\SendMailSummary;
use humhub\modules\activity\models\Activity;
use humhub\modules\activity\models\MailSummaryForm;
use humhub\modules\activity\services\ActivityManager;
use humhub\modules\comment\activities\NewCommentActivity;
use humhub\modules\comment\models\Comment;
use humhub\modules\content\activities\ContentCreatedActivity;
use humhub\modules\content\models\Content;
use humhub\modules\like\activities\LikeActivity;
use humhub\modules\like\models\Like;
use humhub\modules\like\services\LikeService;
use humhub\modules\notification\components\NotificationPrivacy;
use humhub\modules\notification\models\Notification;
use humhub\modules\notification\tests\codeception\unit\notifications\TestNotification;
use humhub\modules\post\models\Post;
use humhub\modules\space\activities\MemberAddedActivity;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\InvalidConfigException;
use yii\helpers\Url;

class MailSummaryTest extends HumHubDbTestCase
{
    public function testHourlyProcess(): void
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_HOURLY,
            'activities' => [ContentCreatedActivity::class],
        ]))->save();

        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Daily Summary Test']);
        $this->assertTrue($post->save());

        MailSummaryProcessor::process(MailSummary::INTERVAL_HOURLY);

        $this->assertMailSent(1);

        /** @var Yii2 $yiiModule */
        $yiiModule = $this->getModule('Yii2');

        /** @var Message $mail */
        $mail = $yiiModule->grabLastSentEmail();
        $this->assertArrayHasKey('user1@example.com', $mail->getTo());
        $this->assertEquals('Latest news', $mail->getSubject());
    }

    public function testDailyProcess(): void
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [ContentCreatedActivity::class],
        ]))->save();

        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Daily Summary Test']);
        $this->assertTrue($post->save());

        MailSummaryProcessor::process(MailSummary::INTERVAL_DAILY);

        $this->assertMailSent(1);

        /** @var Yii2 $yiiModule */
        $yiiModule = $this->getModule('Yii2');

        /** @var Message $mail */
        $mail = $yiiModule->grabLastSentEmail();
        $this->assertArrayHasKey('user1@example.com', $mail->getTo());
        $this->assertEquals('Your daily summary', $mail->getSubject());
    }

    public function testSpaceNameIsEncodedInMail(): void
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [ContentCreatedActivity::class],
        ]))->save();

        $space = Space::findOne(['id' => 4]);
        $space->updateAttributes(['name' => '<b>Bold</b> Space']);

        $post = new Post($space, ['message' => 'Daily Summary Test']);
        $this->assertTrue($post->save());

        MailSummaryProcessor::process(MailSummary::INTERVAL_DAILY);

        $this->assertMailSent(1);

        /* @var $yiiModule Yii2 */
        $yiiModule = $this->getModule('Yii2');

        /* @var $mail Message */
        $mail = $yiiModule->grabLastSentEmail();
        $this->assertStringNotContainsString('<b>Bold</b>', $mail->getHtmlBody());
        $this->assertStringContainsString('&lt;b&gt;Bold&lt;/b&gt; Space</a>', $mail->getHtmlBody());
    }

    public function testWeeklyProcess(): void
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_WEEKLY,
            'activities' => [ContentCreatedActivity::class],
        ]))->save();

        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Daily Summary Test']);
        $this->assertTrue($post->save());

        MailSummaryProcessor::process(MailSummary::INTERVAL_WEEKLY);

        $this->assertMailSent(1);

        /** @var Yii2 $yiiModule */
        $yiiModule = $this->getModule('Yii2');

        /** @var Message $mail */
        $mail = $yiiModule->grabLastSentEmail();
        $this->assertArrayHasKey('user1@example.com', $mail->getTo());
        $this->assertEquals('Your weekly summary', $mail->getSubject());
    }

    public function testMonthlyProcess(): void
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_MONTHLY,
            'activities' => [ContentCreatedActivity::class],
        ]))->save();

        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Monthly Summary Test']);
        $this->assertTrue($post->save());

        MailSummaryProcessor::process(MailSummary::INTERVAL_MONTHLY);

        $this->assertMailSent(1);

        /** @var Yii2 $yiiModule */
        $yiiModule = $this->getModule('Yii2');

        /** @var Message $mail */
        $mail = $yiiModule->grabLastSentEmail();
        $this->assertArrayHasKey('user1@example.com', $mail->getTo());
        $this->assertEquals('Your monthly summary', $mail->getSubject());
    }

    public function testNoneProcess(): void
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_NONE,
            'activities' => [ContentCreatedActivity::class],
        ]))->save();

        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Daily Summary Test']);
        $this->assertTrue($post->save());

        MailSummaryProcessor::process(MailSummary::INTERVAL_NONE);

        $this->assertMailSent(0);
    }

    public function testUserWithoutEmailProcessor(): void
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [ContentCreatedActivity::class],
        ]))->save();

        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Daily Summary Test']);
        $this->assertTrue($post->save());

        $user1 = User::findOne(['id' => 2]);
        $user1->updateAttributes(['email' => null]);

        MailSummaryProcessor::process(MailSummary::INTERVAL_DAILY);

        $this->assertMailSent(0);
    }

    public function testProcessByJob(): void
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [ContentCreatedActivity::class],
        ]))->save();

        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Daily Summary Test']);
        $this->assertTrue($post->save());

        Yii::$app->queue->push(new SendMailSummary(['interval' => MailSummary::INTERVAL_DAILY]));

        $this->assertMailSent(1);

        /** @var Yii2 $yiiModule */
        $yiiModule = $this->getModule('Yii2');

        /** @var Message $mail */
        $mail = $yiiModule->grabLastSentEmail();
        $this->assertArrayHasKey('user1@example.com', $mail->getTo());
        $this->assertEquals('Your daily summary', $mail->getSubject());
    }

    public function testInvalidProcessByJob(): void
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [ContentCreatedActivity::class],
        ]))->save();

        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Daily Summary Test']);
        $this->assertTrue($post->save());

        Yii::$app->queue->push(new SendMailSummary(['interval' => MailSummary::INTERVAL_NONE]));

        $this->assertMailSent(0);
    }

    public function testMailSummaryDailyProcessor(): void
    {
        $this->assertMailSent(0);

        $this->becomeUser('Admin');
        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Summary Test']);
        $this->assertTrue($post->save());

        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();

        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [ContentCreatedActivity::class],
        ]))->save();

        MailSummaryProcessor::process(MailSummary::INTERVAL_DAILY);

        $this->assertMailSent(1);

        /** @var Yii2 $yiiModule */
        $yiiModule = $this->getModule('Yii2');

        /** @var Message $mail */
        $mail = $yiiModule->grabLastSentEmail();
        $this->assertArrayHasKey('user1@example.com', $mail->getTo());
        $this->assertEquals('Your daily summary', $mail->getSubject());
    }

    /**
     * An activity whose target is gone (e.g. a like removed by a concurrent request while its
     * activity was written) must not keep the summary of the other activities from being sent
     */
    public function testSummarySkipsActivityWithoutTarget(): void
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        (new MailSummaryForm([
            'user' => User::findOne(['id' => 2]),
            'interval' => MailSummary::INTERVAL_HOURLY,
            'activities' => [ContentCreatedActivity::class, LikeActivity::class],
        ]))->save();

        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Summary Test']);
        $this->assertTrue($post->save());
        $this->assertTrue((new LikeService($post))->like());

        $activity = Activity::findOne(['class' => LikeActivity::class, 'content_id' => $post->content->id]);
        $this->assertInstanceOf(\humhub\modules\activity\models\Activity::class, $activity);
        Like::deleteAll(['id' => RecordMap::getById($activity->content_addon_record_id, Like::class)->id]);
        Yii::$app->runtimeCache->flush();

        MailSummaryProcessor::process(MailSummary::INTERVAL_HOURLY);

        $this->assertMailSent(1);

        /* @var $yiiModule Yii2 */
        $yiiModule = $this->getModule('Yii2');

        /* @var $mail Message */
        $mail = $yiiModule->grabLastSentEmail();
        $this->assertArrayHasKey('user1@example.com', $mail->getTo());
        $this->assertStringContainsString('Summary Test', $mail->getTextBody());
    }

    public function testResetUserSettings(): void
    {
        $user2 = User::findOne(['id' => 3]);

        $form = new MailSummaryForm([
            'user' => $user2,
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [],
            'limitSpaces' => [Space::findOne(['id' => 3])->guid],
            'limitSpacesMode' => MailSummaryForm::LIMIT_MODE_INCLUDE,
        ]);
        $form->save();

        $form = new MailSummaryForm(['user' => $user2]);
        $form->loadCurrent();
        $this->assertEmpty($form->activities);
        $this->assertNotEmpty($form->limitSpaces);

        (new MailSummaryForm(['user' => $user2, 'interval' => MailSummary::INTERVAL_DAILY,]))->resetUserSettings();

        $form = new MailSummaryForm([
            'user' => $user2,
            'interval' => MailSummary::INTERVAL_DAILY,
        ]);

        $form->loadCurrent();
        $this->assertNotEmpty($form->activities);
        $this->assertEmpty($form->limitSpaces);
    }

    public function testSaveValidatesInput(): void
    {
        $user2 = User::findOne(['id' => 3]);
        $settings = Yii::$app->getModule('activity')->settings->user($user2);
        $interval = $settings->get('mailSummaryInterval');

        $form = new MailSummaryForm(['user' => $user2]);
        $form->loadCurrent();
        $this->assertTrue($form->load(['MailSummaryForm' => [
            'interval' => "1\0" . str_repeat('x', 16),
            'activities' => [ContentCreatedActivity::class],
        ]]));
        $this->assertFalse($form->save());
        $this->assertTrue($form->hasErrors('interval'));
        $this->assertSame($interval, $settings->get('mailSummaryInterval'));

        $form = new MailSummaryForm(['user' => $user2]);
        $form->loadCurrent();
        $this->assertTrue($form->load(['MailSummaryForm' => [
            'interval' => (string) MailSummary::INTERVAL_WEEKLY,
            'activities' => [ContentCreatedActivity::class, NewCommentActivity::class],
        ]]));
        $this->assertTrue($form->save());
        $this->assertEquals(MailSummary::INTERVAL_WEEKLY, $settings->get('mailSummaryInterval'));
    }

    public function testSummarySpaceExcludeFilter(): void
    {
        // Create Post + Comment in Space3
        $this->becomeUser('Admin');
        $post = new Post(Space::findOne(['id' => 3]), ['message' => 'Summary Test']);
        $this->assertTrue($post->save());

        $this->becomeUser('User1');
        $comment = new Comment([
            'message' => 'Summary test comment!',
            'content_id' => $post->content->id,
        ]);
        $this->assertTrue($comment->save());

        // MemberAdded activity in Space4
        $space4 = Space::findOne(['id' => 4]);
        $space4->addMember(4);

        $summaryUser2 = $this->createSummary(User::findOne(['id' => 3]), MailSummary::INTERVAL_DAILY);
        $user2Activities = $summaryUser2->getActivities();

        $this->assertCount(3, $user2Activities);
        $this->assertContainsActivity(ContentCreatedActivity::class, $user2Activities, 'User2 must contain ' . ContentCreatedActivity::class);
        $this->assertContainsActivity(NewCommentActivity::class, $user2Activities, 'User2 must contain ' . NewCommentActivity::class);
        $this->assertContainsActivity(MemberAddedActivity::class, $user2Activities, 'User2 must contain ' . MemberAddedActivity::class);

        // Set no activities by default
        (new MailSummaryForm([
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [
                ContentCreatedActivity::class,
                NewCommentActivity::class,
                MemberAddedActivity::class,
            ],
            'limitSpaces' => [Space::findOne(['id' => 3])->guid],
            'limitSpacesMode' => MailSummaryForm::LIMIT_MODE_INCLUDE,
        ]))->save();

        $user2Activities = $summaryUser2->getActivities();
        $this->assertCount(2, $user2Activities);
        $this->assertContainsActivity(ContentCreatedActivity::class, $user2Activities, 'User2 must contain ' . ContentCreatedActivity::class);
        $this->assertContainsActivity(NewCommentActivity::class, $user2Activities, 'User2 must contain ' . NewCommentActivity::class);

        // Set no activities by default
        (new MailSummaryForm([
            'interval' => MailSummary::INTERVAL_DAILY,
            'user' => User::findOne(['id' => 3]),
            'activities' => [
                ContentCreatedActivity::class,
                NewCommentActivity::class,
                MemberAddedActivity::class,
            ],
            'limitSpaces' => [Space::findOne(['id' => 3])->guid],
            'limitSpacesMode' => MailSummaryForm::LIMIT_MODE_EXCLUDE,
        ]))->save();

        $user2Activities = $summaryUser2->getActivities();
        $this->assertCount(1, $user2Activities);
        $this->assertContainsActivity(MemberAddedActivity::class, $user2Activities, 'User2 must contain ' . MemberAddedActivity::class);
    }

    public function testSummaryUserActivityFilter(): void
    {
        $this->becomeUser('Admin');
        $post = new Post(Space::findOne(['id' => 3]), ['message' => 'Summary Test']);
        $this->assertTrue($post->save());

        $this->becomeUser('User1');
        $comment = new Comment([
            'message' => 'Summary test comment!',
            'content_id' => $post->content->id,
        ]);
        $this->assertTrue($comment->save());

        // Set no activities by default
        (new MailSummaryForm([
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [],
        ]))->save();

        // Overwrite activity filter for User2
        (new MailSummaryForm([
            'interval' => MailSummary::INTERVAL_DAILY,
            'user' => User::findOne(['id' => 3]), // User2
            'activities' => [
                NewCommentActivity::class,
            ],
        ]))->save();

        $summaryUser2 = $this->createSummary(User::findOne(['id' => 3]), MailSummary::INTERVAL_DAILY);
        $user2Activities = $summaryUser2->getActivities();
        $this->assertCount(1, $user2Activities);
        $this->assertContainsActivity(NewCommentActivity::class, $user2Activities, 'User2 must contain ' . NewCommentActivity::class);
    }

    public function testSummaryGlobalActivityFilter(): void
    {
        $this->becomeUser('Admin');
        $post = new Post(Space::findOne(['id' => 3]), ['message' => 'Summary Test']);
        $this->assertTrue($post->save());

        $this->becomeUser('User1');
        $comment = new Comment([
            'message' => 'Summary test comment!',
            'content_id' => $post->content->id,
        ]);
        $this->assertTrue($comment->save());

        $summaryUser2 = $this->createSummary(User::findOne(['id' => 3]), MailSummary::INTERVAL_DAILY);

        // Before global filter we get ContentCreated and NewComment
        $this->assertCount(2, $summaryUser2->getActivities());

        // Set global filter only receive ContentCreated
        (new MailSummaryForm([
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [
                ContentCreatedActivity::class,
            ],
        ]))->save();

        $user2Activities = $summaryUser2->getActivities();
        $this->assertCount(1, $user2Activities);
        $this->assertContainsActivity(ContentCreatedActivity::class, $user2Activities, 'User2 must contain ' . ContentCreatedActivity::class);

        (new MailSummaryForm([
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => [],
        ]))->save();

        $user2Activities = $summaryUser2->getActivities();
        $this->assertCount(0, $user2Activities);
    }

    public function testSummaryNoFilter(): void
    {
        $summaryAdmin = $this->createSummary(User::findOne(['id' => 1]), MailSummary::INTERVAL_DAILY);
        $summaryUser1 = $this->createSummary(User::findOne(['id' => 2]), MailSummary::INTERVAL_DAILY);
        $summaryUser2 = $this->createSummary(User::findOne(['id' => 3]), MailSummary::INTERVAL_DAILY);
        $summaryUser3 = $this->createSummary(User::findOne(['id' => 4]), MailSummary::INTERVAL_DAILY);

        $this->assertEmpty($summaryUser2->getActivities());

        $this->becomeUser('Admin');
        $post = new Post(Space::findOne(['id' => 3]), ['message' => 'Summary Test']);
        $this->assertTrue($post->save());

        $this->becomeUser('User1');
        $comment = new Comment([
            'message' => 'Summary test comment!',
            'content_id' => $post->content->id,
        ]);
        $this->assertTrue($comment->save());

        // Admin only gets comment activity
        $adminActivities = $summaryAdmin->getActivities();
        $this->assertCount(1, $adminActivities);
        $this->assertContainsActivity(NewCommentActivity::class, $adminActivities, 'Admin must contain ' . NewCommentActivity::class);

        // Comment author only gets new content activity
        $user1Activities = $summaryUser1->getActivities();
        $this->assertCount(1, $user1Activities);
        $this->assertContainsActivity(ContentCreatedActivity::class, $user1Activities, 'User1 must contain ' . ContentCreatedActivity::class);

        // Spae member gets both activities
        $user2Activities = $summaryUser2->getActivities();
        $this->assertCount(2, $user2Activities);
        $this->assertContainsActivity(ContentCreatedActivity::class, $user2Activities, 'User2 must contain ' . ContentCreatedActivity::class);
        $this->assertContainsActivity(NewCommentActivity::class, $user2Activities, 'User2 must contain ' . NewCommentActivity::class);

        $user3Activities = $summaryUser3->getActivities();
        codecept_debug($user3Activities);
        $this->assertEmpty($user3Activities);
    }

    public function testSummaryExcludesContentOfPendingSpaceInvite(): void
    {
        $space5 = Space::findOne(['id' => 5]);
        $space5->inviteMember(4, 1, false);

        $this->becomeUser('Admin');
        $post = new Post($space5, Content::VISIBILITY_PRIVATE, ['message' => 'Private space content']);
        $this->assertTrue($post->save());

        // User3 is only invited to the private space and therefore must not receive its activities
        $summaryUser3 = $this->createSummary(User::findOne(['id' => 4]), MailSummary::INTERVAL_DAILY);
        $this->assertEmpty($summaryUser3->getActivities());
    }

    public function testSummaryExcludesContentOfPendingMembershipRequest(): void
    {
        $space5 = Space::findOne(['id' => 5]);
        $space5->requestMembership(4);

        $this->becomeUser('Admin');
        $post = new Post($space5, Content::VISIBILITY_PRIVATE, ['message' => 'Private space content']);
        $this->assertTrue($post->save());

        // User3 only applied for membership and therefore must not receive the space activities
        $summaryUser3 = $this->createSummary(User::findOne(['id' => 4]), MailSummary::INTERVAL_DAILY);
        $this->assertEmpty($summaryUser3->getActivities());
    }

    public function testSummaryShowsTheUnreadNotificationCount(): void
    {
        $user = $this->userWithSummaryActivity();
        $this->notify($user, ['originator_id' => 3]);
        $this->notify($user, ['originator_id' => 4]);

        $this->assertTrue($this->createSummary($user, MailSummary::INTERVAL_DAILY)->send());

        /** @var Message $mail */
        $mail = $this->getModule('Yii2')->grabLastSentEmail();
        $html = $mail->getSymfonyEmail()->getHtmlBody();
        $text = (string) $mail->getSymfonyEmail()->getTextBody();
        $overviewUrl = Url::to(['/notification/overview'], true);

        $this->assertStringContainsString('You have 2 unread notifications', $html);
        $this->assertStringContainsString(Html::encode($overviewUrl), $html);
        $this->assertStringContainsString('You have 2 unread notifications: ' . $overviewUrl, $text);
        $this->assertLessThan(strpos($text, 'Latest updates'), strpos($text, 'You have 2 unread notifications'), 'the count comes first');
    }

    public function testSummaryWithoutUnreadNotificationsHasNoCountLine(): void
    {
        $user = $this->userWithSummaryActivity();
        $this->notify($user, ['seen_at' => date('Y-m-d H:i:s')]);

        $this->assertTrue($this->createSummary($user, MailSummary::INTERVAL_DAILY)->send());

        /** @var Message $mail */
        $mail = $this->getModule('Yii2')->grabLastSentEmail();
        $overviewUrl = Url::to(['/notification/overview'], true);
        foreach ([$mail->getSymfonyEmail()->getHtmlBody(), $mail->getSymfonyEmail()->getTextBody()] as $body) {
            $this->assertStringNotContainsString('unread notification', $body);
            $this->assertStringNotContainsString($overviewUrl, $body);
        }
    }

    public function testNoSummaryForUnreadNotificationsAlone(): void
    {
        $user = $this->notificationSummaryUser();
        $this->notify($user);

        MailSummaryProcessor::process(MailSummary::INTERVAL_DAILY);

        $this->assertMailSent(0);
    }

    public function testSummaryLinksToTheBaseUrl(): void
    {
        $user = $this->userWithSummaryActivity();
        $this->notify($user, ['originator_id' => 3]);
        // a request to another host the installation answers to
        Yii::$app->urlManager->setHostInfo('http://other-host.example');

        $this->assertTrue($this->createSummary($user, MailSummary::INTERVAL_DAILY)->send());

        /* @var $mail Message */
        $mail = $this->getModule('Yii2')->grabLastSentEmail();
        $html = $mail->getSymfonyEmail()->getHtmlBody();
        $text = (string) $mail->getSymfonyEmail()->getTextBody();
        $this->assertStringNotContainsString('other-host.example', $html);
        $this->assertStringNotContainsString('other-host.example', $text);
        $this->assertSame('http://other-host.example', Yii::$app->urlManager->getHostInfo());

        // the links of a summary sent by the cron: the Base URL "http://localhost" of the test configuration
        Yii::$app->urlManager->setHostInfo('http://localhost');
        $activity = Activity::find()->orderBy(['id' => SORT_DESC])->one();
        $activityUrl = ActivityManager::load($activity)->getUrl(true);
        $this->assertStringContainsString('href="' . $activityUrl . '"', $html);
        $this->assertStringContainsString(Html::encode(Url::to(['/notification/overview'], true)), $html);
        $this->assertStringContainsString(Html::encode(Url::to(['/activity/user'], true)), $html);
        $this->assertStringContainsString('Unsubscribe: ' . Url::to(['/activity/user'], true), $text);
    }

    public function testSendRestoresTheViewParams(): void
    {
        $user = $this->userWithSummaryActivity();
        Yii::$app->view->params['unsubscribeUrl'] = 'previous';

        try {
            $this->assertTrue($this->createSummary($user, MailSummary::INTERVAL_DAILY)->send());

            $this->assertSame('previous', Yii::$app->view->params['unsubscribeUrl']);
            $this->assertArrayNotHasKey('showUnsubscribe', Yii::$app->view->params);
        } finally {
            unset(Yii::$app->view->params['unsubscribeUrl']);
        }
    }

    public function testRedactedSummaryShowsNoContentAndNoSpaces(): void
    {
        $user = $this->userWithSecretActivities();
        Yii::$app->getModule('notification')->setPrivacy(NotificationPrivacy::Redacted);

        $this->assertTrue($this->createSummary($user, MailSummary::INTERVAL_DAILY)->send());

        /** @var Message $mail */
        $mail = $this->getModule('Yii2')->grabLastSentEmail();
        $html = $mail->getSymfonyEmail()->getHtmlBody();
        $text = (string)$mail->getSymfonyEmail()->getTextBody();

        $this->assertStringContainsString('<strong>Admin Tester</strong> created a new Post.', $html);
        $this->assertStringContainsString('<strong>Sara Tester</strong> commented on a Post.', $html);
        $this->assertStringContainsString('Admin Tester created a new Post.', $text);
        $this->assertStringContainsString('Sara Tester commented on a Post.', $text);
        $this->assertStringContainsString('You have 1 unread notification', $text);
        foreach ([$html, $text] as $body) {
            $this->assertStringNotContainsString('Secret plans', $body);
            $this->assertStringNotContainsString('Secret comment', $body);
            $this->assertStringNotContainsString('Space 3', $body);
        }
    }

    public function testMinimalSummaryShowsTheNumberOfActivitiesOnly(): void
    {
        $user = $this->userWithSecretActivities();
        Yii::$app->getModule('notification')->setPrivacy(NotificationPrivacy::Minimal);

        $this->assertTrue($this->createSummary($user, MailSummary::INTERVAL_DAILY)->send());

        /** @var Message $mail */
        $mail = $this->getModule('Yii2')->grabLastSentEmail();
        $html = $mail->getSymfonyEmail()->getHtmlBody();
        $text = (string)$mail->getSymfonyEmail()->getTextBody();
        $dashboardUrl = Url::to(['/dashboard/dashboard'], true);

        $this->assertSame('Your daily summary', $mail->getSubject());
        $this->assertStringContainsString('2 new activities', $html);
        $this->assertStringContainsString(Html::encode($dashboardUrl), $html);
        $this->assertStringContainsString('2 new activities: ' . $dashboardUrl, $text);
        $this->assertStringContainsString('You have 1 unread notification', $text);
        foreach ([$html, $text] as $body) {
            $this->assertStringNotContainsString('Admin Tester', $body);
            $this->assertStringNotContainsString('Sara Tester', $body);
            $this->assertStringNotContainsString('Secret', $body);
            $this->assertStringNotContainsString('Space 3', $body);
        }
    }

    /**
     * User1 gets the daily summary of created contents and comments: Admin's post in Space 3 and
     * User2's comment on it; one unread notification.
     */
    private function userWithSecretActivities(): User
    {
        $user = $this->notificationSummaryUser([ContentCreatedActivity::class, NewCommentActivity::class]);
        $post = new Post(Space::findOne(['id' => 3]), ['message' => 'Secret plans']);
        $this->assertTrue($post->save());

        $this->becomeUser('User2');
        $comment = new Comment(['message' => 'Secret comment', 'content_id' => $post->content->id]);
        $this->assertTrue($comment->save());

        Notification::deleteAll(['user_id' => $user->id]);
        $this->notify($user, ['originator_id' => 3]);

        return $user;
    }

    /**
     * User1 gets the daily summary of created contents, everyone else none; the user has no
     * notifications.
     */
    private function userWithSummaryActivity(): User
    {
        $user = $this->notificationSummaryUser([ContentCreatedActivity::class]);
        $this->becomeUser('Admin');
        $post = new Post(Space::findOne(['id' => 4]), ['message' => 'Summary with notifications']);
        $this->assertTrue($post->save());
        Notification::deleteAll(['user_id' => $user->id]);

        return $user;
    }

    /**
     * User1 gets the daily summary, without activities (unless given), everyone else none; the
     * user has no notifications.
     *
     * @param string[] $activities
     */
    private function notificationSummaryUser(array $activities = []): User
    {
        $this->becomeUser('Admin');
        (new MailSummaryForm(['interval' => MailSummary::INTERVAL_NONE]))->save();
        $user = User::findOne(['id' => 2]);
        (new MailSummaryForm([
            'user' => $user,
            'interval' => MailSummary::INTERVAL_DAILY,
            'activities' => $activities,
        ]))->save();
        Notification::deleteAll(['user_id' => $user->id]);

        return $user;
    }

    private function notify(User $user, array $attributes = []): Notification
    {
        $record = new Notification(array_merge([
            'class' => TestNotification::class,
            'user_id' => $user->id,
            'originator_id' => 1,
            'listed' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ], $attributes));
        $this->assertTrue($record->save());

        return $record;
    }

    private function assertContainsActivity($activityClass, $activities, $message = null): void
    {
        foreach ($activities as $record) {
            $activity = ActivityManager::load($record);

            if ($activity::class === $activityClass) {
                $this->assertTrue(true, $message);
                return;
            }
        }

        $this->assertTrue(false, $message);
    }

    /**
     * @return MailSummary
     * @throws InvalidConfigException
     */
    private function createSummary($user, $interval)
    {
        return Yii::createObject([
            'class' => MailSummary::class,
            'user' => $user,
            'interval' => $interval,
        ]);
    }

}
