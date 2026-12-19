<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace live\functional;

use humhub\modules\live\driver\MercurePushDriver;
use humhub\modules\live\driver\Poll;
use humhub\modules\user\models\User;
use live\FunctionalTester;
use PHPUnit\Framework\Assert;
use Yii;

class MercureTokenCest
{
    public function _before(FunctionalTester $I): void
    {
        Yii::$app->live->driver = new class ([
            'hubUrl' => 'https://example.test/.well-known/mercure',
            'jwtKeyPublisher' => 'test-publisher-key-0123456789abcdef',
            'jwtKeySubscriber' => 'test-subscriber-key-0123456789abcdef',
        ]) extends MercurePushDriver {
            public function onContentContainerLegitimationChanged(User $user, $legitimation = []): void
            {
                // Resolving the grants can publish an event on a cache miss. This suite has no hub.
            }
        };
        $I->haveHttpHeader('Accept', 'application/json');
    }

    public function testGuestGetsNoToken(FunctionalTester $I): void
    {
        $I->stopFollowingRedirects();
        $I->amOnRoute('/live/mercure/token');

        $I->dontSeeResponseCodeIs(200);
        $I->dontSeeInSource('"jwt"');
    }

    public function testPasswordChangeBlocksTokenRenewal(FunctionalTester $I): void
    {
        $I->amLoggedInAs(2);
        User::findOne(2)->setMustChangePassword(true);
        $I->amOnRoute('/live/mercure/token');

        $I->seeResponseCodeIs(403);
        $I->dontSeeInSource('"jwt"');
    }

    public function testTokenResponseCannotBeStored(FunctionalTester $I): void
    {
        $I->amLoggedInAs(2);
        $I->amOnRoute('/live/mercure/token');

        $I->seeResponseCodeIs(200);
        $body = json_decode($I->grabPageSource(), true, 512, JSON_THROW_ON_ERROR);
        Assert::assertNotEmpty($body['jwt'] ?? null);
        Assert::assertContains('no-store', array_map('trim', explode(',', Yii::$app->response->headers->get('Cache-Control', ''))));
    }

    public function testAnotherLiveDriverReturnsNotFound(FunctionalTester $I): void
    {
        Yii::$app->live->driver = new Poll();
        $I->amLoggedInAs(2);
        $I->amOnRoute('/live/mercure/token');

        $I->seeResponseCodeIs(404);
        $I->dontSeeInSource('"jwt"');
    }
}
