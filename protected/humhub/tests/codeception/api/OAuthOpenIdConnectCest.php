<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\api;

use ApiTester;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use humhub\modules\oauth\models\Client;
use humhub\modules\oauth\Module;
use humhub\modules\oauth\tests\codeception\_support\OAuthTestHelper;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use Yii;

/**
 * OpenID Connect: discovery, JWKS and the ID token, from the side of a relying party.
 */
class OAuthOpenIdConnectCest
{
    private const BASE = 'http://localhost:8080/';
    private const REDIRECT_URI = 'https://rp.example.org/callback';
    private const SECRET = 'rp-s3cret';
    private const NONCE = 'n-0S6_WzA2Mj';

    public function _before(ApiTester $I): void
    {
        Module::instance()->getKeyStore()->generateIfMissing();
    }

    /**
     * A relying party as SSO tools register it: a confidential client with a secret. The api suite does not roll
     * back: the caller deletes it (its grants cascade).
     */
    private function relyingParty(array $scopes = ['profile', 'email']): Client
    {
        Yii::$app->getModule('oauth')->settings->set('allowClients', true);
        $client = new Client([
            'client_id' => 'rp-' . bin2hex(random_bytes(4)), 'type' => Client::TYPE_ADMIN, 'name' => 'Relying Party',
            'secret_hash' => hash('sha256', self::SECRET),
            'redirect_uris' => json_encode([self::REDIRECT_URI]),
            'scopes' => json_encode($scopes), 'is_active' => 1, 'created_at' => time(),
        ]);
        $client->save(false);
        return $client;
    }

    /**
     * Signs in as user 2 and exchanges the code like a relying party: `client_secret_basic`, no PKCE.
     *
     * @param string[] $scopes
     * @return array<string, mixed> the token response
     */
    private function signIn(ApiTester $I, Client $client, array $scopes, ?int $authTime = null): array
    {
        $code = OAuthTestHelper::issueAuthorizationCode(2, null, $client->client_id, self::REDIRECT_URI, $scopes, self::NONCE, $authTime);

        $I->haveHttpHeader('Authorization', 'Basic ' . base64_encode($client->client_id . ':' . self::SECRET));
        $I->sendPost(self::BASE . 'oauth/token', ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => self::REDIRECT_URI]);
        $I->unsetHttpHeader('Authorization');
        $I->seeResponseCodeIs(200);

        return json_decode($I->grabResponse(), true);
    }

    /**
     * @return array<string, mixed> the token response
     */
    private function refresh(ApiTester $I, Client $client, string $refreshToken): array
    {
        $I->haveHttpHeader('Authorization', 'Basic ' . base64_encode($client->client_id . ':' . self::SECRET));
        $I->sendPost(self::BASE . 'oauth/token', ['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken]);
        $I->unsetHttpHeader('Authorization');
        $I->seeResponseCodeIs(200);

        return json_decode($I->grabResponse(), true);
    }

    /**
     * @return array the claims of the ID token, verified with a key of the JWKS endpoint
     */
    private function verify(ApiTester $I, string $idToken): array
    {
        $I->sendGet(self::BASE . 'oauth/jwks');
        $I->seeResponseCodeIs(200);

        return (array)JWT::decode($idToken, JWK::parseKeySet(json_decode($I->grabResponse(), true)));
    }

    public function testDiscovery(ApiTester $I): void
    {
        $I->sendGet(self::BASE . '.well-known/openid-configuration');
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson([
            'response_types_supported' => ['code'],
            'response_modes_supported' => ['query'],
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => ['RS256'],
            'request_uri_parameter_supported' => false,
        ]);
        Assert::assertSame(Module::instance()->getIssuer(), $I->grabDataFromResponseByJsonPath('$.issuer')[0]);
        Assert::assertStringEndsWith('/oauth/jwks', $I->grabDataFromResponseByJsonPath('$.jwks_uri')[0]);
        Assert::assertStringEndsWith('/oauth/logout', $I->grabDataFromResponseByJsonPath('$.end_session_endpoint')[0]);
        Assert::assertStringEndsWith('/oauth/userinfo', $I->grabDataFromResponseByJsonPath('$.userinfo_endpoint')[0]);
        Assert::assertContains('openid', $I->grabDataFromResponseByJsonPath('$.scopes_supported')[0]);
        Assert::assertContains('email_verified', $I->grabDataFromResponseByJsonPath('$.claims_supported')[0]);
    }

    public function testJwksPublishesTheSigningKey(ApiTester $I): void
    {
        $I->sendGet(self::BASE . 'oauth/jwks');
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['keys' => [['kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => Module::instance()->getKeyStore()->getKeyId()]]]);
    }

    public function testSignInReturnsAVerifiableIdToken(ApiTester $I): void
    {
        $client = $this->relyingParty();
        try {
            $authTime = time() - 30;
            $tokens = $this->signIn($I, $client, ['openid', 'profile', 'email'], $authTime);
            $claims = $this->verify($I, $tokens['id_token']);

            $I->sendGet(self::BASE . '.well-known/openid-configuration');
            Assert::assertSame($I->grabDataFromResponseByJsonPath('$.issuer')[0], $claims['iss']);
            Assert::assertSame($client->client_id, $claims['aud']);
            Assert::assertSame(User::findOne(['id' => 2])->guid, $claims['sub']);
            Assert::assertSame(self::NONCE, $claims['nonce']);
            Assert::assertSame($authTime, $claims['auth_time']);
            Assert::assertGreaterThan($claims['iat'], $claims['exp']);
            Assert::assertSame('User1', $claims['preferred_username']);
            Assert::assertSame('user1@example.com', $claims['email']);
            Assert::assertTrue($claims['email_verified']);

            // the ID token names the same user as the userinfo endpoint
            $I->haveHttpHeader('Authorization', 'Bearer ' . $tokens['access_token']);
            $I->sendGet(self::BASE . 'oauth/userinfo');
            $I->seeResponseCodeIs(200);
            Assert::assertSame($I->grabDataFromResponseByJsonPath('$.sub')[0], $claims['sub']);
        } finally {
            $client->delete();
        }
    }

    public function testOpenidAloneIdentifiesTheUser(ApiTester $I): void
    {
        $client = $this->relyingParty([]);
        try {
            $tokens = $this->signIn($I, $client, ['openid']);
            $claims = $this->verify($I, $tokens['id_token']);

            Assert::assertSame(User::findOne(['id' => 2])->guid, $claims['sub']);
            Assert::assertArrayNotHasKey('email', $claims);
            Assert::assertArrayNotHasKey('name', $claims);
            Assert::assertArrayNotHasKey('auth_time', $claims, 'not known, so not claimed');

            $I->haveHttpHeader('Authorization', 'Bearer ' . $tokens['access_token']);
            $I->sendGet(self::BASE . 'oauth/userinfo');
            $I->seeResponseCodeIs(200);
            Assert::assertSame(['sub' => $claims['sub']], json_decode($I->grabResponse(), true));
        } finally {
            $client->delete();
        }
    }

    public function testNoIdTokenWithoutOpenid(ApiTester $I): void
    {
        $client = $this->relyingParty();
        try {
            $tokens = $this->signIn($I, $client, ['profile']);

            Assert::assertArrayHasKey('access_token', $tokens);
            Assert::assertArrayNotHasKey('id_token', $tokens);
        } finally {
            $client->delete();
        }
    }

    public function testRefreshReturnsAnIdTokenOfTheSameSignIn(ApiTester $I): void
    {
        $client = $this->relyingParty();
        try {
            $authTime = time() - 30;
            $tokens = $this->signIn($I, $client, ['openid', 'profile'], $authTime);
            $first = $this->verify($I, $tokens['id_token']);

            // Two refreshes deep: every rotated refresh token carries the sign-in on
            foreach ([1, 2] as $round) {
                $tokens = $this->refresh($I, $client, $tokens['refresh_token']);
                $claims = $this->verify($I, $tokens['id_token']);

                Assert::assertSame([$first['iss'], $first['sub'], $first['aud']], [$claims['iss'], $claims['sub'], $claims['aud']]);
                Assert::assertSame($authTime, $claims['auth_time'], 'the time of the original authentication');
                Assert::assertArrayNotHasKey('nonce', $claims);
                Assert::assertGreaterThanOrEqual($first['iat'], $claims['iat']);
            }
        } finally {
            $client->delete();
        }
    }

    public function testRefreshAfterASignInWithoutOpenidReturnsNoIdToken(ApiTester $I): void
    {
        $client = $this->relyingParty();
        try {
            $tokens = $this->refresh($I, $client, $this->signIn($I, $client, ['profile'])['refresh_token']);

            Assert::assertArrayNotHasKey('id_token', $tokens);
        } finally {
            $client->delete();
        }
    }

    public function testIdTokenIsNoAccessToken(ApiTester $I): void
    {
        $client = $this->relyingParty();
        try {
            $idToken = $this->signIn($I, $client, ['openid', 'profile'])['id_token'];

            $I->haveHttpHeader('Authorization', 'Bearer ' . $idToken);
            $I->sendGet(self::BASE . 'oauth/userinfo');
            $I->seeResponseCodeIs(401);

            $I->sendGet('account');
            $I->seeResponseCodeIs(401);
        } finally {
            $client->delete();
        }
    }
}
