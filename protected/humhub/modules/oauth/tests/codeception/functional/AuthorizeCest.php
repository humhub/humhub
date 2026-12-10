<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\tests\codeception\functional;

use DateTimeImmutable;
use FunctionalTester;
use humhub\components\psr\HttpFactory;
use humhub\modules\oauth\components\AuthorizationServerFactory;
use humhub\modules\oauth\models\AuthCode;
use humhub\modules\oauth\models\Client;
use humhub\modules\notification\models\Notification;
use humhub\modules\oauth\models\Grant;
use humhub\modules\oauth\notifications\GrantCreatedNotification;
use humhub\modules\oauth\Module;
use humhub\modules\oauth\services\GrantService;
use humhub\modules\oauth\services\IdTokenService;
use humhub\modules\oauth\tests\codeception\_support\OAuthTestHelper;
use humhub\modules\user\components\SudoMode;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use Yii;
use yii\helpers\Url;

class AuthorizeCest
{
    public function _before(FunctionalTester $I): void
    {
        Module::instance()->getKeyStore()->generateIfMissing();
        $this->cleanUp();
    }

    public function _after(FunctionalTester $I): void
    {
        $this->cleanUp();
    }

    private function cleanUp(): void
    {
        Grant::deleteAll();
        Client::deleteAll(['not', ['client_id' => Client::SYSTEM_CLIENT_ID]]);
        Module::instance()->settings->delete('allowClients');
        Module::instance()->settings->delete('appIds');
    }

    private function params(string $clientId = Client::SYSTEM_CLIENT_ID, string $scope = '', string $redirectUri = OAuthTestHelper::REDIRECT_URI): array
    {
        return [
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'state' => 'xyz',
            'scope' => $scope,
            'code_challenge' => OAuthTestHelper::challenge(str_repeat('v', 64)),
            'code_challenge_method' => 'S256',
        ];
    }

    public function testGuestIsSentToTheLogin(FunctionalTester $I): void
    {
        $I->amOnRoute('/oauth/authorize/index', $this->params());
        $I->seeInCurrentUrl(ltrim(Url::to(['/user/auth/login']), '/'));
    }

    public function testAppSignInShowsTheConfirmationAndCreatesAGrant(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->params());
        $I->see('Sign in to the app on this device?');
        $I->see(Yii::$app->name, '#oauth-authorize .card-body');

        $grants = Grant::find()->where(['user_id' => 1])->count();
        $I->stopFollowingRedirects();
        $I->click('Allow');
        $I->seeResponseCodeIsRedirection();
        Assert::assertEquals($grants + 1, Grant::find()->where(['user_id' => 1])->count());
    }

    public function testDenyCreatesNoGrant(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->params());

        $grants = Grant::find()->count();
        $I->stopFollowingRedirects();
        $I->click('Deny');
        $I->seeResponseCodeIsRedirection();
        Assert::assertEquals($grants, Grant::find()->count());
    }

    public function testAdminClientShowsItsScopes(FunctionalTester $I): void
    {
        Yii::$app->getModule('oauth')->settings->set('allowClients', true);
        (new Client([
            'client_id' => 'agent', 'type' => Client::TYPE_ADMIN, 'name' => 'Research Agent',
            'redirect_uris' => json_encode(['http://127.0.0.1/callback']),
            'scopes' => json_encode(['content:read', 'spaces:read']),
            'is_active' => 1, 'created_at' => time(),
        ]))->save(false);

        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->params('agent', 'content:read', 'http://127.0.0.1:43123/callback'));
        $I->see('Research Agent');
        $I->see('Read content, comments and likes');
        $I->dontSee('Read Spaces and memberships');
    }

    public function testNoAuthorizationWhileImpersonating(FunctionalTester $I): void
    {
        $I->amAdmin();
        Yii::$app->user->getImpersonation()->start(User::findOne(['id' => 2]));

        $I->amOnRoute('/oauth/authorize/index', $this->params());
        $I->seeResponseCodeIs(403);
    }

    private function createAdminClient(array $attributes = []): void
    {
        Module::instance()->settings->set('allowClients', true);
        (new Client($attributes + [
            'client_id' => 'agent', 'type' => Client::TYPE_ADMIN, 'name' => 'Research Agent',
            'redirect_uris' => json_encode(['http://127.0.0.1/callback']),
            'scopes' => json_encode(['content:read']),
            'is_active' => 1, 'created_at' => time(),
        ]))->save(false);
    }

    private function location(): string
    {
        return Yii::$app->response->headers->get('Location') ?? '';
    }

    public function testPlainPkceIsRejected(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', ['code_challenge_method' => 'plain'] + $this->params());
        $I->seeResponseCodeIsRedirection();
        Assert::assertStringContainsString('error=invalid_request', $this->location());
        Assert::assertStringContainsString('state=xyz', $this->location());
    }

    public function testUnallowedScopeIsRejected(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->params('agent', 'spaces:read', 'http://127.0.0.1/callback'));
        $I->seeResponseCodeIsRedirection();
        Assert::assertStringContainsString('error=invalid_scope', $this->location());
        Assert::assertStringContainsString('state=xyz', $this->location());
    }

    public function testUnregisteredScopesAreDropped(FunctionalTester $I): void
    {
        $this->createAdminClient(['scopes' => json_encode(['content:read', 'gone:read'])]);
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->params('agent', 'gone:read content:read', 'http://127.0.0.1/callback'));
        $I->see('Read content, comments and likes');
        $I->dontSee('gone:read');

        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->params('agent', 'gone:read', 'http://127.0.0.1/callback'));
        $I->seeResponseCodeIsRedirection();
        Assert::assertStringContainsString('error=invalid_scope', $this->location());
    }

    public function testAllowRedirectsWithCodeAndState(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->params());
        $I->stopFollowingRedirects();
        $I->click('Allow');
        Assert::assertStringStartsWith(OAuthTestHelper::REDIRECT_URI . '?', $this->location());
        Assert::assertStringContainsString('code=', $this->location());
        Assert::assertStringContainsString('state=xyz', $this->location());
    }

    public function testAdditionalAppIdSignsInAsTheApp(FunctionalTester $I): void
    {
        Module::instance()->settings->set('appIds', json_encode(['com.acme.app']));

        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->params(Client::SYSTEM_CLIENT_ID, '', 'com.acme.app:/oauth/callback'));
        $I->see('Sign in to the app on this device?');
        $I->stopFollowingRedirects();
        $I->click('Allow');
        Assert::assertStringStartsWith('com.acme.app:/oauth/callback?', $this->location());
        Assert::assertStringContainsString('code=', $this->location());

        // The built-in app keeps working
        $I->startFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->params());
        $I->stopFollowingRedirects();
        $I->click('Allow');
        Assert::assertStringStartsWith(OAuthTestHelper::REDIRECT_URI . '?', $this->location());
    }

    public function testUnknownAppIdIsRejected(FunctionalTester $I): void
    {
        Module::instance()->settings->set('appIds', json_encode(['com.acme.app']));

        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->params(Client::SYSTEM_CLIENT_ID, '', 'com.other.app:/oauth/callback'));
        $I->seeResponseCodeIs(400);
        Assert::assertSame('', $this->location());
    }

    public function testDenyRedirectsWithAccessDenied(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->params());
        $I->stopFollowingRedirects();
        $I->click('Deny');
        Assert::assertStringContainsString('error=access_denied', $this->location());
        Assert::assertStringContainsString('state=xyz', $this->location());
    }

    public function testRequestIdIsSingleUse(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->params());
        $requestId = $I->grabValueFrom('input[name=request]');
        $I->stopFollowingRedirects();
        $I->sendAjaxPostRequest(Url::to(['/oauth/authorize/index']), ['request' => $requestId, 'decision' => 'deny']);
        $I->seeResponseCodeIsRedirection();
        $I->sendAjaxPostRequest(Url::to(['/oauth/authorize/index']), ['request' => $requestId, 'decision' => 'allow']);
        $I->seeResponseCodeIs(400);
    }

    public function testOnlyTheLatestPendingRequestsAreKept(FunctionalTester $I): void
    {
        $I->amAdmin();
        $requestIds = [];
        for ($i = 0; $i < 6; $i++) {
            $I->amOnRoute('/oauth/authorize/index', $this->params());
            $requestIds[] = $I->grabValueFrom('input[name=request]');
        }

        $I->stopFollowingRedirects();
        $I->sendAjaxPostRequest(Url::to(['/oauth/authorize/index']), ['request' => $requestIds[0], 'decision' => 'deny']);
        $I->seeResponseCodeIs(400);
        $I->sendAjaxPostRequest(Url::to(['/oauth/authorize/index']), ['request' => $requestIds[1], 'decision' => 'deny']);
        $I->seeResponseCodeIsRedirection();
    }

    public function testErrorsWithoutAVerifiedRedirectAreShownHere(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->stopFollowingRedirects();

        $I->amOnRoute('/oauth/authorize/index', $this->params('unknown-client'));
        $I->seeResponseCodeIs(400);
        Assert::assertSame('', $this->location());
        $I->see('The app is unknown, or the address it wants to return to is not registered for it.');

        $I->amOnRoute('/oauth/authorize/index', $this->params(Client::SYSTEM_CLIENT_ID, '', 'https://evil.example/cb'));
        $I->seeResponseCodeIs(400);
        Assert::assertSame('', $this->location());

        $params = $this->params();
        unset($params['code_challenge'], $params['code_challenge_method']);
        $I->amOnRoute('/oauth/authorize/index', $params);
        $I->seeResponseCodeIs(400);
        Assert::assertSame('', $this->location());
        $I->see('Code challenge must be provided');
        Assert::assertStringNotContainsString('"error"', $I->grabPageSource(), 'a HumHub error page, not the JSON body');
    }

    public function testSkipConsentRedirectsImmediately(FunctionalTester $I): void
    {
        $this->createAdminClient(['skip_consent' => 1]);
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->params('agent', 'content:read', 'http://127.0.0.1/callback'));
        $I->seeResponseCodeIsRedirection();
        Assert::assertStringContainsString('code=', $this->location());
        Assert::assertEquals(1, Grant::find()->where(['user_id' => 1])->count());
    }

    public function testAuthorizingAsksForTheSudoModeFirst(FunctionalTester $I): void
    {
        // A programmatic login is no interactive one: the sudo mode is not active
        $I->amLoggedInAs(User::findOne(['id' => 1]));
        $I->amOnRoute('/oauth/authorize/index', $this->params());
        $I->seeCurrentUrlMatches('~user%2Fsudo%2Fconfirm~');
        $I->dontSee('Sign in to the app on this device?');

        $I->submitForm('#sudo-confirm-form', ['SudoConfirmForm[password]' => 'admin&humhub@PASS%worD!']);
        $I->see('Sign in to the app on this device?');
    }

    public function testSkipConsentIssuesNoCodeWithoutTheSudoMode(FunctionalTester $I): void
    {
        $this->createAdminClient(['skip_consent' => 1]);
        $I->amLoggedInAs(User::findOne(['id' => 1]));
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->params('agent', 'content:read', 'http://127.0.0.1/callback'));
        $I->seeResponseCodeIsRedirection();
        Assert::assertStringContainsString('user%2Fsudo%2Fconfirm', $this->location());
        Assert::assertStringStartsNotWith('http://127.0.0.1/callback', $this->location());
        Assert::assertEquals(0, Grant::find()->where(['user_id' => 1])->count());
    }

    private function notificationCount(): int
    {
        return (int)Notification::find()->where(['class' => GrantCreatedNotification::class, 'user_id' => 1])->count();
    }

    public function testApprovingAnAdminClientNotifiesTheUser(FunctionalTester $I): void
    {
        Notification::deleteAll(['class' => GrantCreatedNotification::class]);
        $this->createAdminClient();
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->params('agent', 'content:read', 'http://127.0.0.1/callback'));
        $I->stopFollowingRedirects();
        $I->click('Allow');
        Assert::assertSame(1, $this->notificationCount());
    }

    public function testAppSignInAndDenyNotifyNobody(FunctionalTester $I): void
    {
        Notification::deleteAll(['class' => GrantCreatedNotification::class]);
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->params());
        $I->stopFollowingRedirects();
        $I->click('Allow');
        Assert::assertSame(0, $this->notificationCount());

        $this->createAdminClient();
        $I->amOnRoute('/oauth/authorize/index', $this->params('agent', 'content:read', 'http://127.0.0.1/callback'));
        $I->click('Deny');
        Assert::assertSame(0, $this->notificationCount());
    }

    private function agentParams(string $scope = 'content:read'): array
    {
        return $this->params('agent', $scope, 'http://127.0.0.1/callback');
    }

    public function testAConfidentialClientAsksForTheConsentOnce(FunctionalTester $I): void
    {
        Notification::deleteAll(['class' => GrantCreatedNotification::class]);
        $this->createAdminClient(['secret_hash' => hash('sha256', 'secret')]);
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->agentParams());
        $I->see('Research Agent');
        $I->stopFollowingRedirects();
        $I->click('Allow');
        Assert::assertStringContainsString('code=', $this->location());

        $I->amOnRoute('/oauth/authorize/index', $this->agentParams());
        $I->seeResponseCodeIsRedirection();
        Assert::assertStringStartsWith('http://127.0.0.1/callback?', $this->location());
        Assert::assertStringContainsString('code=', $this->location());
        Assert::assertSame(1, (int)Grant::find()->where(['user_id' => 1])->count(), 'the grant is continued');
        Assert::assertSame(1, $this->notificationCount());
    }

    public function testMoreScopesAskAgainAndAreAddedToTheGrant(FunctionalTester $I): void
    {
        $this->createAdminClient(['secret_hash' => hash('sha256', 'secret'), 'scopes' => json_encode(['content:read', 'spaces:read'])]);
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->agentParams());
        $I->stopFollowingRedirects();
        $I->click('Allow');

        $I->amOnRoute('/oauth/authorize/index', $this->agentParams('content:read spaces:read'));
        $I->see('Read spaces and memberships');
        $I->click('Allow');
        Assert::assertStringContainsString('code=', $this->location());

        $grants = Grant::find()->where(['user_id' => 1])->all();
        Assert::assertCount(1, $grants);
        Assert::assertEqualsCanonicalizing(['content:read', 'spaces:read'], $grants[0]->getScopeIds());
    }

    public function testAPublicClientAsksEveryTimeButKeepsOneGrant(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->agentParams());
        $I->stopFollowingRedirects();
        $I->click('Allow');

        $I->amOnRoute('/oauth/authorize/index', $this->agentParams());
        $I->seeResponseCodeIs(200);
        $I->see('Research Agent');
        $I->click('Allow');
        Assert::assertStringContainsString('code=', $this->location());
        Assert::assertSame(1, (int)Grant::find()->where(['user_id' => 1])->count());
    }

    public function testSigningInAgainNeedsNoSudoMode(FunctionalTester $I): void
    {
        $this->createAdminClient(['secret_hash' => hash('sha256', 'secret')]);
        $client = Client::findByClientId('agent');
        (new GrantService())->createOAuthGrant(User::findOne(['id' => 1]), $client, ['content:read']);

        // A programmatic login is no interactive one: the sudo mode is not active
        $I->amLoggedInAs(User::findOne(['id' => 1]));
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->agentParams());
        Assert::assertStringStartsWith('http://127.0.0.1/callback?', $this->location());

        // Adding scopes to the grant does
        $client->updateAttributes(['scopes' => json_encode(['content:read', 'spaces:read'])]);
        $I->amOnRoute('/oauth/authorize/index', $this->agentParams('content:read spaces:read'));
        Assert::assertStringContainsString('user%2Fsudo%2Fconfirm', $this->location());
    }

    public function testAPublicClientAlwaysNeedsTheSudoMode(FunctionalTester $I): void
    {
        // Its code needs no secret: whoever holds the session and starts the request could redeem it
        $this->createAdminClient(['skip_consent' => 1]);
        (new GrantService())->createOAuthGrant(User::findOne(['id' => 1]), Client::findByClientId('agent'), ['content:read']);

        $I->amLoggedInAs(User::findOne(['id' => 1]));
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->agentParams());
        Assert::assertStringContainsString('user%2Fsudo%2Fconfirm', $this->location());
        Assert::assertStringStartsNotWith('http://127.0.0.1/callback', $this->location());
    }

    public function testAClientRestrictedToOtherGroupsIsRefused(FunctionalTester $I): void
    {
        $this->createAdminClient(['group_ids' => json_encode([3])]);
        $I->amLoggedInAs(User::findOne(['id' => 1]));
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->agentParams());
        $I->seeResponseCodeIs(403);
        $I->see('You have no access to Research Agent.');
        Assert::assertSame(0, (int)Grant::find()->where(['user_id' => 1])->count());

        // A member (user 1 is in the group of the administrators) gets to the sudo mode and the consent
        Client::updateAll(['group_ids' => json_encode([1, 3])], ['client_id' => 'agent']);
        $I->amOnRoute('/oauth/authorize/index', $this->agentParams());
        Assert::assertStringContainsString('user%2Fsudo%2Fconfirm', $this->location());
    }

    public function testRemovedFromTheGroupsBeforeTheDecisionGetsNoGrant(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->agentParams());
        Client::updateAll(['group_ids' => json_encode([3])], ['client_id' => 'agent']);

        $I->stopFollowingRedirects();
        $I->click('Allow');
        Assert::assertStringContainsString('error=access_denied', $this->location());
        Assert::assertSame(0, (int)Grant::find()->where(['user_id' => 1])->count());
    }

    private function oidcParams(array $extra = [], string $scope = 'openid content:read'): array
    {
        return $extra + $this->params('agent', $scope, 'http://127.0.0.1/callback');
    }

    /**
     * The sudo mode is active, its last confirmation is the given seconds ago.
     */
    private function confirmedAgo(int $seconds): void
    {
        Yii::$app->session->set(SudoMode::SESSION_KEY, ['userId' => 1, 'time' => time(), 'confirmedAt' => time() - $seconds]);
    }

    public function testTheCodeKeepsNonceAndAuthTime(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['nonce' => 'n-0S6_WzA2Mj']));
        $I->see('Sign you in with your account');
        $I->stopFollowingRedirects();
        $I->click('Allow');
        Assert::assertStringContainsString('code=', $this->location());

        $code = AuthCode::findOne(['grant_id' => Grant::findOne(['user_id' => 1])->id]);
        Assert::assertTrue((bool)$code->openid);
        Assert::assertSame('n-0S6_WzA2Mj', $code->nonce);
        Assert::assertEqualsWithDelta(time(), (int)$code->auth_time, 60, 'the interactive login');
    }

    public function testTheIdTokenOfASignInCarriesNonceAndAuthTime(FunctionalTester $I): void
    {
        $this->createAdminClient(['skip_consent' => 1]);
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['nonce' => 'n-0S6_WzA2Mj'], 'openid'));
        parse_str((string)parse_url($this->location(), PHP_URL_QUERY), $query);

        $request = HttpFactory::instance()->createServerRequest('POST', 'http://localhost/oauth/token')->withParsedBody([
            'grant_type' => 'authorization_code', 'client_id' => 'agent', 'redirect_uri' => 'http://127.0.0.1/callback',
            'code' => $query['code'], 'code_verifier' => str_repeat('v', 64),
        ]);
        $response = AuthorizationServerFactory::createAuthorizationServer()->respondToAccessTokenRequest($request, HttpFactory::instance()->createResponse());
        $idToken = json_decode((string)$response->getBody(), true)['id_token'];
        $claims = json_decode(base64_decode(strtr(explode('.', $idToken)[1], '-_', '+/')), true);

        Assert::assertSame(User::findOne(['id' => 1])->guid, $claims['sub']);
        Assert::assertSame('n-0S6_WzA2Mj', $claims['nonce']);
        Assert::assertEqualsWithDelta(time(), $claims['auth_time'], 60, 'the interactive login');
    }

    public function testATooLongNonceIsRejected(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['nonce' => str_repeat('n', 256)]));
        Assert::assertStringContainsString('error=invalid_request', $this->location());
    }

    public function testPromptNoneSendsAGuestBackWithLoginRequired(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'none']));
        $I->seeResponseCodeIsRedirection();
        Assert::assertStringStartsWith('http://127.0.0.1/callback?', $this->location());
        Assert::assertStringContainsString('error=login_required', $this->location());
        Assert::assertStringContainsString('state=xyz', $this->location());
    }

    public function testPromptNoneNeverRedirectsToAnUnregisteredUri(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'none', 'redirect_uri' => 'https://evil.example/cb']));
        Assert::assertStringNotContainsString('evil.example', $this->location());
    }

    public function testPromptNoneCannotBeCombined(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'none login']));
        Assert::assertStringContainsString('error=invalid_request', $this->location());
    }

    public function testPromptNoneAnswersConsentRequired(FunctionalTester $I): void
    {
        // A public client asks for the consent every time
        $this->createAdminClient();
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'none']));
        Assert::assertStringStartsWith('http://127.0.0.1/callback?', $this->location());
        Assert::assertStringContainsString('error=consent_required', $this->location());
    }

    public function testPromptNoneAnswersLoginRequiredInsteadOfTheSudoMode(FunctionalTester $I): void
    {
        $this->createAdminClient(['skip_consent' => 1]);
        $I->amLoggedInAs(User::findOne(['id' => 1]));
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'none']));
        Assert::assertStringStartsWith('http://127.0.0.1/callback?', $this->location());
        Assert::assertStringContainsString('error=login_required', $this->location());
        Assert::assertEquals(0, Grant::find()->where(['user_id' => 1])->count());
    }

    public function testPromptNoneSignsInSilently(FunctionalTester $I): void
    {
        $this->createAdminClient(['secret_hash' => hash('sha256', 'secret')]);
        (new GrantService())->createOAuthGrant(User::findOne(['id' => 1]), Client::findByClientId('agent'), ['openid', 'content:read']);

        $I->amLoggedInAs(User::findOne(['id' => 1]));
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'none']));
        Assert::assertStringStartsWith('http://127.0.0.1/callback?', $this->location());
        Assert::assertStringContainsString('code=', $this->location());
    }

    public function testPromptLoginAsksForThePasswordAgain(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $this->confirmedAgo(120);

        // The sudo mode is active, that is enough without the prompt
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams());
        $I->see('Research Agent');

        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'login']));
        $I->seeCurrentUrlMatches('~user%2Fsudo%2Fconfirm~');
        $I->submitForm('#sudo-confirm-form', ['SudoConfirmForm[password]' => 'admin&humhub@PASS%worD!']);
        $I->see('Research Agent');
    }

    public function testSigningInOnTheWayCountsForPromptLogin(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'login']));
        $I->fillField('Login[username]', 'admin');
        $I->click('#continue-button');
        $I->fillField('Login[password]', 'admin&humhub@PASS%worD!');
        $I->stopFollowingRedirects();
        $I->click('#login-button');

        // The arrival before the login counts, also when the return comes seconds after it
        sleep(2);
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'login']));
        $I->seeResponseCodeIs(200);
        $I->see('Research Agent');
    }

    public function testSigningInAgainWithSsoCountsForPromptLogin(FunctionalTester $I): void
    {
        // "Sign in again" of the sudo mode (users without a password) ends the session: the arrival outlives it
        $this->createAdminClient();
        $I->amAdmin();
        $this->confirmedAgo(120);
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'login']));
        $I->seeCurrentUrlMatches('~user%2Fsudo%2Fconfirm~');

        // Not amAdmin(): its login page flushes the cache
        Yii::$app->user->logout();
        $I->amOnRoute('/user/auth/login');
        $I->fillField('Login[username]', 'admin');
        $I->click('#continue-button');
        $I->fillField('Login[password]', 'admin&humhub@PASS%worD!');
        $I->click('#login-button');
        sleep(2);
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'login']));
        $I->see('Research Agent');
    }

    public function testMaxAgeAsksForThePasswordWhenTheConfirmationIsOlder(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $this->confirmedAgo(600);

        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['max_age' => '3600']));
        $I->see('Research Agent');

        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['max_age' => '300']));
        $I->seeCurrentUrlMatches('~user%2Fsudo%2Fconfirm~');
    }

    public function testMaxAgeAfterALoginByCookieAsksForThePassword(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        // Active, but no confirmation recorded: as after a login by cookie and a protected request
        Yii::$app->session->set(SudoMode::SESSION_KEY, ['userId' => 1, 'time' => time()]);

        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['max_age' => '3600']));
        $I->seeCurrentUrlMatches('~user%2Fsudo%2Fconfirm~');
    }

    public function testPromptConsentAsksAgain(FunctionalTester $I): void
    {
        $this->createAdminClient(['secret_hash' => hash('sha256', 'secret')]);
        (new GrantService())->createOAuthGrant(User::findOne(['id' => 1]), Client::findByClientId('agent'), ['openid', 'content:read']);
        $I->amAdmin();

        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'consent']));
        $I->seeResponseCodeIs(200);
        $I->see('Research Agent');
    }

    private function idToken(int $userId, string $clientId = 'agent', string $expires = '+1 hour'): string
    {
        return (new IdTokenService())->create(User::findOne(['id' => $userId]), $clientId, ['openid'], new DateTimeImmutable($expires));
    }

    /**
     * A confidential client whose grant holds the scopes: it signs in without a page.
     */
    private function createSilentClient(): void
    {
        $this->createAdminClient(['secret_hash' => hash('sha256', 'secret')]);
        (new GrantService())->createOAuthGrant(User::findOne(['id' => 1]), Client::findByClientId('agent'), ['openid', 'content:read']);
    }

    public function testAHintOfAnotherUserAnswersLoginRequired(FunctionalTester $I): void
    {
        $this->createSilentClient();
        $I->amLoggedInAs(User::findOne(['id' => 1]));
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'none', 'id_token_hint' => $this->idToken(2)]));
        Assert::assertStringContainsString('error=login_required', $this->location());
    }

    public function testAHintOfAnotherUserIsRefusedWithoutPromptNone(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['id_token_hint' => $this->idToken(2)]));
        Assert::assertStringStartsWith('http://127.0.0.1/callback?', $this->location());
        Assert::assertStringContainsString('error=login_required', $this->location());
    }

    public function testAnExpiredHintOfTheUserSignsInSilently(FunctionalTester $I): void
    {
        $this->createSilentClient();
        $I->amLoggedInAs(User::findOne(['id' => 1]));
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'none', 'id_token_hint' => $this->idToken(1, 'agent', '-1 day')]));
        Assert::assertStringContainsString('code=', $this->location());
    }

    public function testAHintThatDoesNotVerifyIsIgnored(FunctionalTester $I): void
    {
        $this->createSilentClient();
        $I->amLoggedInAs(User::findOne(['id' => 1]));
        $I->stopFollowingRedirects();

        $retired = $this->idToken(2);
        Module::instance()->getKeyStore()->rotateKeyPair(compromised: true);
        foreach (['not-a-token', $retired, $this->idToken(2, 'other-client')] as $hint) {
            $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['prompt' => 'none', 'id_token_hint' => $hint]));
            Assert::assertStringContainsString('code=', $this->location());
        }
    }

    public function testAPostedRequestContinuesAsGet(FunctionalTester $I): void
    {
        // OpenID Connect allows the authorization request as POST, also cross-site without a CSRF token
        $this->createAdminClient();
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->sendAjaxPostRequest(Url::to(['/oauth/authorize/index']), $this->oidcParams(['nonce' => 'n-1']));

        $I->seeResponseCodeIs(303);
        parse_str((string)parse_url($this->location(), PHP_URL_QUERY), $query);
        Assert::assertSame('agent', $query['client_id'] ?? null);
        Assert::assertSame('n-1', $query['nonce'] ?? null);
    }

    public function testRequestObjectsAreNotSupported(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $I->stopFollowingRedirects();

        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['request' => 'eyJhbGciOiJub25lIn0.e30.']));
        Assert::assertStringStartsWith('http://127.0.0.1/callback?', $this->location());
        Assert::assertStringContainsString('error=request_not_supported', $this->location());

        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['request_uri' => 'https://rp.example.org/request.jwt']));
        Assert::assertStringContainsString('error=request_uri_not_supported', $this->location());
    }

    public function testAnUnregisteredRedirectUriIsExplained(FunctionalTester $I): void
    {
        $this->createAdminClient();
        $I->amAdmin();
        $I->amOnRoute('/oauth/authorize/index', $this->oidcParams(['redirect_uri' => 'https://evil.example/cb']));

        $I->seeResponseCodeIs(400);
        $I->see('The app is unknown, or the address it wants to return to is not registered for it.');
    }
}
