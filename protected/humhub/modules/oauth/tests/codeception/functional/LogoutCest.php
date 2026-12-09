<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\tests\codeception\functional;

use DateTimeImmutable;
use FunctionalTester;
use humhub\modules\oauth\models\Client;
use humhub\modules\oauth\models\Grant;
use humhub\modules\oauth\Module;
use humhub\modules\oauth\services\IdTokenService;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use Yii;
use yii\helpers\Url;

/**
 * RP-initiated logout (OpenID Connect RP-Initiated Logout 1.0).
 */
class LogoutCest
{
    private const SIGNED_OUT = 'https://rp.example.org/signed-out';

    public function _before(FunctionalTester $I): void
    {
        Module::instance()->getKeyStore()->generateIfMissing();
        $this->cleanUp();
        Module::instance()->settings->set('allowClients', true);
        (new Client([
            'client_id' => 'agent', 'type' => Client::TYPE_ADMIN, 'name' => 'Research Agent',
            'redirect_uris' => json_encode(['https://rp.example.org/callback']),
            'post_logout_redirect_uris' => json_encode([self::SIGNED_OUT]),
            'scopes' => json_encode(['profile']), 'is_active' => 1, 'created_at' => time(),
        ]))->save(false);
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
    }

    private function hint(int $userId, string $clientId = 'agent'): string
    {
        return (new IdTokenService())->create(User::findOne(['id' => $userId]), $clientId, ['openid'], new DateTimeImmutable('-1 hour'));
    }

    private function location(): string
    {
        return Yii::$app->response->headers->get('Location') ?? '';
    }

    private function seeSignedIn(FunctionalTester $I, bool $signedIn): void
    {
        $I->stopFollowingRedirects();
        $I->amOnRoute('/user/account/edit');
        $signedIn ? $I->seeResponseCodeIs(200) : Assert::assertMatchesRegularExpression('~user(/|%2F)auth(/|%2F)login~', $this->location());
    }

    public function testTheUserOfAVerifiedHintIsSignedOutAtOnce(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/logout/index', ['id_token_hint' => $this->hint(1), 'post_logout_redirect_uri' => self::SIGNED_OUT, 'state' => 'abc']);

        Assert::assertSame(self::SIGNED_OUT . '?state=abc', $this->location());
        $this->seeSignedIn($I, false);
    }

    public function testWithoutAHintTheUserConfirms(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/oauth/logout/index', ['client_id' => 'agent', 'post_logout_redirect_uri' => self::SIGNED_OUT, 'state' => 'abc']);
        $I->see('Research Agent');

        $I->stopFollowingRedirects();
        $I->click('Sign out');
        Assert::assertSame(self::SIGNED_OUT . '?state=abc', $this->location());
        $this->seeSignedIn($I, false);
    }

    public function testAHintOfAnotherUserIsConfirmed(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/oauth/logout/index', ['id_token_hint' => $this->hint(2)]);
        $I->see('Sign out');
        $this->seeSignedIn($I, true);
    }

    public function testDecliningKeepsTheUserSignedIn(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/oauth/logout/index', ['client_id' => 'agent', 'post_logout_redirect_uri' => self::SIGNED_OUT]);
        $I->stopFollowingRedirects();
        $I->click('Stay signed in');

        Assert::assertStringNotContainsString('rp.example.org', $this->location());
        $this->seeSignedIn($I, true);
    }

    public function testAnUnregisteredPostLogoutUriIsRefused(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/logout/index', ['id_token_hint' => $this->hint(1), 'post_logout_redirect_uri' => 'https://evil.example/out']);

        $I->seeResponseCodeIs(400);
        $this->seeSignedIn($I, true);
    }

    public function testClientIdAndHintMustAgree(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/logout/index', ['id_token_hint' => $this->hint(1), 'client_id' => 'other']);

        $I->seeResponseCodeIs(400);
        $this->seeSignedIn($I, true);
    }

    public function testAGuestIsSentOnAtOnce(FunctionalTester $I): void
    {
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/logout/index', ['client_id' => 'agent', 'post_logout_redirect_uri' => self::SIGNED_OUT, 'state' => 'abc']);

        Assert::assertSame(self::SIGNED_OUT . '?state=abc', $this->location());
    }

    public function testWithoutAPostLogoutUriTheUserLandsHere(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->amOnRoute('/oauth/logout/index', ['id_token_hint' => $this->hint(1)]);

        Assert::assertStringNotContainsString('rp.example.org', $this->location());
        $this->seeSignedIn($I, false);
    }

    public function testACrossSitePostContinuesAsGet(FunctionalTester $I): void
    {
        // A cross-site POST carries no Lax session cookie: the redirect to a GET does
        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->sendAjaxPostRequest(Url::to(['/oauth/logout/index']), ['client_id' => 'agent', 'post_logout_redirect_uri' => self::SIGNED_OUT]);

        $I->seeResponseCodeIs(303);
        Assert::assertStringContainsString('post_logout_redirect_uri=' . rawurlencode(self::SIGNED_OUT), $this->location());
        $this->seeSignedIn($I, true);
    }
}
