<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\tests\codeception\functional;

use FunctionalTester;
use humhub\components\gates\GateManager;
use humhub\modules\oauth\models\Client;
use humhub\modules\oauth\models\Grant;
use humhub\modules\oauth\services\GrantService;
use humhub\modules\oauth\services\WebSessionService;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use Yii;
use yii\helpers\Url;

class WebSessionCest
{
    private function appGrant(int $userId): Grant
    {
        return (new GrantService())->createOAuthGrant(User::findOne(['id' => $userId]), Client::findByClientId(Client::SYSTEM_CLIENT_ID), ['full']);
    }

    /**
     * Loads the code's URL the way the app does: with the secret header.
     */
    private function redeem(FunctionalTester $I, Grant $grant, array $params = [], ?string $secret = null): array
    {
        $credentials = (new WebSessionService())->createCode($grant);
        $this->open($I, $credentials['code'], $secret ?? $credentials['secret'], $params);

        return $credentials;
    }

    private function open(FunctionalTester $I, string $code, ?string $secret, array $params = []): void
    {
        if ($secret !== null) {
            $I->haveHttpHeader(WebSessionService::SECRET_HEADER, $secret);
        }
        $I->amOnRoute('/oauth/web-session/index', ['code' => $code] + $params);
        $I->deleteHeader(WebSessionService::SECRET_HEADER);
    }

    public function _after(): void
    {
        Grant::deleteAll();
    }

    public function testCodeLogsInAndBindsTheSession(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant, ['returnUrl' => Url::to(['/user/account/edit'])]);

        Assert::assertSame(2, (int)Yii::$app->user->id);
        Assert::assertSame($grant->id, (int)Yii::$app->session->get(WebSessionService::SESSION_KEY_GRANT));
        Assert::assertTrue((bool)Yii::$app->session->get(GateManager::SESSION_KEY_ISSUED_CREDENTIAL));
        $I->seeInCurrentUrl('account');
    }

    public function testCodeIsSingleUse(FunctionalTester $I): void
    {
        $credentials = $this->redeem($I, $this->appGrant(2));

        $this->open($I, $credentials['code'], $credentials['secret']);
        $I->seeResponseCodeIs(400);
    }

    public function testCodeWithoutSecretHeaderIsRejected(FunctionalTester $I): void
    {
        $credentials = (new WebSessionService())->createCode($this->appGrant(2));

        $this->open($I, $credentials['code'], null);
        $I->seeResponseCodeIs(400);
        Assert::assertTrue(Yii::$app->user->isGuest);
    }

    public function testWrongSecretIsRejectedAndDoesNotConsumeTheCode(FunctionalTester $I): void
    {
        $credentials = (new WebSessionService())->createCode($this->appGrant(2));

        $this->open($I, $credentials['code'], 'wrong');
        $I->seeResponseCodeIs(400);
        Assert::assertTrue(Yii::$app->user->isGuest);

        $this->open($I, $credentials['code'], $credentials['secret']);
        $I->seeResponseCodeIs(200);
        Assert::assertSame(2, (int)Yii::$app->user->id);
    }

    public function testAbsoluteReturnUrlsAreIgnored(FunctionalTester $I): void
    {
        $this->redeem($I, $this->appGrant(2), ['returnUrl' => 'https://evil.example/']);
        $I->dontSeeInCurrentUrl('evil');
    }

    public function testUnsafeReturnUrlsLandOnTheHomePage(FunctionalTester $I): void
    {
        $I->stopFollowingRedirects();
        foreach (['//evil.example', '/\\evil', "/\t/evil", 'https://evil.example/'] as $returnUrl) {
            $this->redeem($I, $this->appGrant(2), ['returnUrl' => $returnUrl]);
            $location = $I->grabHttpHeader('Location');
            Assert::assertStringNotContainsString('evil', $location, $returnUrl);
            Assert::assertStringEndsWith(Url::home(), $location, $returnUrl);
        }
    }

    public function testRedirectIsNotCached(FunctionalTester $I): void
    {
        $I->stopFollowingRedirects();
        $this->redeem($I, $this->appGrant(2));

        $I->seeResponseCodeIsRedirection();
        Assert::assertSame('no-store', $I->grabHttpHeader('Cache-Control'));
        Assert::assertSame('no-referrer', $I->grabHttpHeader('Referrer-Policy'));
    }

    public function testSameLoggedInUserGetsAFreshSession(FunctionalTester $I): void
    {
        $I->amUser1();
        Assert::assertSame(2, (int)Yii::$app->user->id);
        $sessionId = Yii::$app->session->getId();
        Assert::assertNull(Yii::$app->session->get(WebSessionService::SESSION_KEY_GRANT));

        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);

        Assert::assertSame(2, (int)Yii::$app->user->id);
        Assert::assertNotSame($sessionId, Yii::$app->session->getId());
        Assert::assertSame($grant->id, (int)Yii::$app->session->get(WebSessionService::SESSION_KEY_GRANT));
    }

    public function testRedemptionIssuesNoAutoLoginCookie(FunctionalTester $I): void
    {
        // An auto-login cookie of an earlier login in this WebView
        $admin = User::findOne(['id' => 1]);
        $I->setCookie('_identity', json_encode([$admin->id, $admin->getAuthKey(), 3600]));
        // Auto-login cookies are skipped for CLI requests, which test requests are
        Yii::$app->set('request', array_merge(Yii::$app->getComponents()['request'], ['isConsoleRequest' => false]));

        $I->stopFollowingRedirects();
        $this->redeem($I, $this->appGrant(2));

        Assert::assertSame(2, (int)Yii::$app->user->id);
        $I->dontSeeCookie('_identity');
    }

    public function testRehandoffForTheSameGrantKeepsTheGrant(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);
        $this->redeem($I, $grant);

        Assert::assertNotNull(Grant::findOne(['id' => $grant->id]));
        Assert::assertSame(2, (int)Yii::$app->user->id);
        Assert::assertSame($grant->id, (int)Yii::$app->session->get(WebSessionService::SESSION_KEY_GRANT));
    }

    public function testADifferentLoggedInUserIsReplaced(FunctionalTester $I): void
    {
        $I->amAdmin();
        $this->redeem($I, $this->appGrant(2));
        Assert::assertSame(2, (int)Yii::$app->user->id);
    }

    public function testRevokingTheGrantEndsTheSession(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);

        (new GrantService())->revoke($grant);

        $I->amOnRoute('/user/account/edit');
        $I->seeInCurrentUrl('login');
    }

    public function testAnUnusableGrantEndsTheSession(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);

        $grant->updateAttributes(['expires_at' => time() - 1]);

        $I->amOnRoute('/user/account/edit');
        $I->seeInCurrentUrl('login');
        Assert::assertTrue(Yii::$app->user->isGuest);
    }

    public function testANewCodeIsRedeemedDespiteARevokedBinding(FunctionalTester $I): void
    {
        $old = $this->appGrant(2);
        $this->redeem($I, $old);
        (new GrantService())->revoke($old);

        $new = $this->appGrant(2);
        $this->redeem($I, $new);

        Assert::assertSame(2, (int)Yii::$app->user->id);
        Assert::assertSame($new->id, (int)Yii::$app->session->get(WebSessionService::SESSION_KEY_GRANT));
    }

    public function testAStaleBindingOfAGuestSessionIsDroppedSilently(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);

        // A session timeout switches the identity without logging out
        Yii::$app->user->switchIdentity(null);
        $I->amOnRoute('/user/auth/login');

        Assert::assertNull(Yii::$app->session->get(WebSessionService::SESSION_KEY_GRANT));
        Assert::assertNotNull(Grant::findOne(['id' => $grant->id]));
    }

    public function testABindingOfAnotherUserIsDroppedSilently(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);

        Yii::$app->user->switchIdentity(User::findOne(['id' => 1]));
        $I->amOnRoute('/user/account/edit');

        Assert::assertSame(1, (int)Yii::$app->user->id);
        Assert::assertNull(Yii::$app->session->get(WebSessionService::SESSION_KEY_GRANT));
        Assert::assertNotNull(Grant::findOne(['id' => $grant->id]));
    }

    public function testALaterLoginOfAnotherUserClearsTheBinding(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);

        // Session timeout, then a login without a request in between (e.g. by auto-login cookie)
        Yii::$app->user->switchIdentity(null);
        Yii::$app->user->login(User::findOne(['id' => 1]));
        (new GrantService())->revoke($grant);

        $I->amOnRoute('/user/account/edit');
        $I->dontSeeInCurrentUrl('login');
        Assert::assertSame(1, (int)Yii::$app->user->id);
    }

    public function testImpersonationKeepsTheBindingUntilTheGrantEnds(FunctionalTester $I): void
    {
        $grant = $this->appGrant(1);
        $this->redeem($I, $grant);
        Assert::assertTrue(Yii::$app->user->getImpersonation()->start(User::findOne(['id' => 2])));

        $I->amOnRoute('/user/account/edit');
        Assert::assertSame(2, (int)Yii::$app->user->id);
        Assert::assertSame($grant->id, (int)Yii::$app->session->get(WebSessionService::SESSION_KEY_GRANT));

        (new GrantService())->revoke($grant);

        $I->amOnRoute('/user/account/edit');
        $I->seeInCurrentUrl('login');
        Assert::assertTrue(Yii::$app->user->isGuest);
    }

    public function testAJsonRequestOfARevokedSessionGetsLoginRequired(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);
        (new GrantService())->revoke($grant);

        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendAjaxGetRequest(Url::to(['/user/account/edit']));
        $I->seeResponseCodeIs(403);
        Assert::assertTrue(Yii::$app->user->isGuest);
    }

    public function testSessionLessLoginsLeaveTheBindingAlone(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);

        // As a module's API auth method logs in on the API's session-less user component
        $apiUser = Yii::createObject(array_merge(Yii::$app->getComponents()['user'], ['enableSession' => false]));
        $apiUser->login(User::findOne(['id' => 2]));
        $apiUser->logout();

        Assert::assertSame($grant->id, (int)Yii::$app->session->get(WebSessionService::SESSION_KEY_GRANT));
        Assert::assertNotNull(Grant::findOne(['id' => $grant->id]));
    }

    public function testOtherLogoutsOnlyUnbind(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);

        // For example the maintenance mode gate or a required login
        Yii::$app->user->logout();

        Assert::assertNotNull(Grant::findOne(['id' => $grant->id]));
    }

    public function testLogoutInTheWebViewRevokesTheGrant(FunctionalTester $I): void
    {
        $grant = $this->appGrant(2);
        $this->redeem($I, $grant);

        $I->sendAjaxPostRequest(Url::to(['/user/auth/logout']));

        Assert::assertNull(Grant::findOne(['id' => $grant->id]));
    }

    public function testRegularLogoutLeavesGrantsAlone(FunctionalTester $I): void
    {
        $grant = $this->appGrant(1);
        $I->amAdmin();
        $I->sendAjaxPostRequest(Url::to(['/user/auth/logout']));

        Assert::assertNotNull(Grant::findOne(['id' => $grant->id]));
    }
}
