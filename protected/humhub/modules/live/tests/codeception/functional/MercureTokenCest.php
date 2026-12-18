<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace live\functional;

use humhub\components\Request;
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

    public function testBackgroundRefreshPreservesIdleDeadline(FunctionalTester $I): void
    {
        $I->amLoggedInAs(2);
        $deadline = time() + 30;
        $key = Yii::$app->user->authTimeoutParam;
        Yii::$app->session->set($key, $deadline);
        $this->reloadUserComponent();
        $I->haveHttpHeader(Request::HEADER_BACKGROUND, '1');
        $I->amOnRoute('/live/mercure/token');

        $I->seeResponseCodeIs(200);
        Assert::assertSame($deadline, Yii::$app->session->get($key));
    }

    public function testBackgroundRefreshRejectsExpiredSession(FunctionalTester $I): void
    {
        $I->amLoggedInAs(2);
        Yii::$app->session->set(Yii::$app->user->authTimeoutParam, time() - 1);
        $this->reloadUserComponent();
        $I->haveHttpHeader(Request::HEADER_BACKGROUND, '1');
        $I->stopFollowingRedirects();
        $I->amOnRoute('/live/mercure/token');

        $I->seeResponseCodeIs(403);
        $I->dontSeeInSource('"jwt"');
    }

    public function testBackgroundRefreshRenewsRememberedLoginAfterIdleExpiry(FunctionalTester $I): void
    {
        $user = Yii::$app->user;
        Assert::assertTrue($user->login(User::findOne(2), 3600));
        $cookie = Yii::$app->response->cookies->get($user->identityCookie['name']);
        Assert::assertNotNull($cookie);
        $I->setCookie($cookie->name, $cookie->value);

        $key = $user->authTimeoutParam;
        Yii::$app->session->set($key, time() - 1);
        $this->reloadUserComponent();
        $I->haveHttpHeader(Request::HEADER_BACKGROUND, '1');
        $I->amOnRoute('/live/mercure/token');

        $I->seeResponseCodeIs(200);
        $body = json_decode($I->grabPageSource(), true, 512, JSON_THROW_ON_ERROR);
        Assert::assertNotEmpty($body['jwt'] ?? null);
        Assert::assertSame(2, (int) Yii::$app->user->id);
        Assert::assertGreaterThan(time(), Yii::$app->session->get($key));
    }

    public function testBackgroundPollPreservesIdleDeadline(FunctionalTester $I): void
    {
        Yii::$app->live->driver = new Poll();
        $I->amLoggedInAs(2);
        $deadline = time() + 30;
        $key = Yii::$app->user->authTimeoutParam;
        Yii::$app->session->set($key, $deadline);
        $this->reloadUserComponent();
        $I->haveHttpHeader(Request::HEADER_BACKGROUND, '1');
        $I->amOnRoute('/live/poll/index', ['last' => time()]);

        $I->seeResponseCodeIs(200);
        $I->seeInSource('"queryTime"');
        Assert::assertSame($deadline, Yii::$app->session->get($key));
    }

    public function testExplicitKeepAliveStillRenewsIdleDeadline(FunctionalTester $I): void
    {
        $I->amLoggedInAs(2);
        $deadline = time() + 30;
        $key = Yii::$app->user->authTimeoutParam;
        Yii::$app->session->set($key, $deadline);
        $this->reloadUserComponent();
        $I->haveHttpHeader(Request::HEADER_BACKGROUND, '1');
        $I->sendAjaxPostRequest('/index-test.php?r=user%2Fsession%2Fkeep-alive');

        $I->seeResponseCodeIs(200);
        Assert::assertGreaterThan($deadline, Yii::$app->session->get($key));
    }

    public function testUnregisteredGetRouteStillRenewsIdleDeadline(FunctionalTester $I): void
    {
        $I->amLoggedInAs(2);
        $deadline = time() + 30;
        $key = Yii::$app->user->authTimeoutParam;
        Yii::$app->session->set($key, $deadline);
        $this->reloadUserComponent();
        $I->haveHttpHeader(Request::HEADER_BACKGROUND, '1');
        $I->amOnRoute('/user/account/search-tags-json');

        $I->seeResponseCodeIs(200);
        Assert::assertGreaterThan($deadline, Yii::$app->session->get($key));
    }

    private function reloadUserComponent(): void
    {
        // Codeception keeps the user from amLoggedInAs() in memory between requests.
        Yii::$app->set('user', Yii::$app->getComponents()['user']);
    }
}
