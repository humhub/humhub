<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace notification\functional;

use humhub\modules\content\models\Content;
use humhub\modules\content\notifications\ContentCreated;
use humhub\modules\notification\models\Notification;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use notification\FunctionalTester;
use PHPUnit\Framework\Assert;
use yii\helpers\Url;

class ListCest
{
    public function testSkipNotificationsAboutContentWhichIsNoLongerViewable(FunctionalTester $I)
    {
        $I->wantTo('see only notifications about content I can still view in the notification list');
        $I->amAdmin();

        $recipient = User::findOne(['id' => 2]);
        $visiblePost = $this->createPost(Space::findOne(['id' => 3]), 'VisibleMessage');
        $hiddenPost = $this->createPost(Space::findOne(['id' => 5]), 'HiddenMessage');
        Notification::deleteAll(['user_id' => $recipient->id]);

        // An older notification the user can view, followed by more hidden ones than checked per request (5 x 6)
        $time = time();
        $visibleId = $this->createNotification($visiblePost, $recipient, $time - 3600);
        for ($i = 1; $i <= 31; $i++) {
            $this->createNotification($hiddenPost, $recipient, $time - 100 + $i);
        }
        Assert::assertCount(32, Notification::findGrouped($recipient)->all());

        Space::findOne(['id' => 5])->removeMember($recipient->id);

        $I->logout();
        $I->amUser1();

        $I->sendAjaxGetRequest(Url::to(['/notification/list']));
        $I->seeResponseCodeIs(200);
        $result = json_decode($I->grabPageSource(), true);
        Assert::assertTrue($result['incomplete']);
        Assert::assertSame(6, $result['counter']);
        Assert::assertSame('', $result['output']);
        Assert::assertGreaterThan($visibleId, $result['lastEntryId']);

        $I->sendAjaxGetRequest(Url::to(['/notification/list', 'from' => $result['lastEntryId']]));
        $I->seeResponseCodeIs(200);
        $result = json_decode($I->grabPageSource(), true);
        Assert::assertFalse($result['incomplete']);
        Assert::assertSame(1, $result['counter']);
        Assert::assertSame($visibleId, $result['lastEntryId']);
        Assert::assertStringContainsString('VisibleMessage', $result['output']);
        Assert::assertStringNotContainsString('HiddenMessage', $result['output']);
    }

    private function createPost(Space $space, string $message): Post
    {
        $post = new Post(['message' => $message]);
        $post->content->setContainer($space);
        $post->content->visibility = Content::VISIBILITY_PRIVATE;
        Assert::assertTrue($post->save());

        return $post;
    }

    private function createNotification(Post $post, User $recipient, int $createdAt): int
    {
        $notification = ContentCreated::instance()->from(User::findOne(['id' => 1]))->about($post);
        Assert::assertTrue($notification->saveRecord($recipient));

        // As sent by the WebTarget; ordered by creation date, which must follow the IDs for the cursor of the list
        $notification->record->updateAttributes([
            'send_web_notifications' => 1,
            'created_at' => date('Y-m-d H:i:s', $createdAt),
        ]);

        return $notification->record->id;
    }
}
