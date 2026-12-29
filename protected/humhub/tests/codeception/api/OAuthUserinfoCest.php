<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\api;

use ApiTester;
use humhub\modules\oauth\models\Client;
use humhub\modules\oauth\Module;
use humhub\modules\oauth\tests\codeception\_support\OAuthTestHelper;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use Yii;

/**
 * The userinfo endpoint of the OAuth server.
 */
class OAuthUserinfoCest
{
    private const BASE = 'http://localhost:8080/';

    public function _before(ApiTester $I): void
    {
        Module::instance()->getKeyStore()->generateIfMissing();
    }

    /**
     * The api suite does not roll back: the caller deletes the client (its grants cascade).
     *
     * @param string[] $scopes
     */
    private function adminClient(array $scopes): Client
    {
        Yii::$app->getModule('oauth')->settings->set('allowClients', true);
        $client = new Client([
            'client_id' => 'sso-' . bin2hex(random_bytes(4)), 'type' => Client::TYPE_ADMIN, 'name' => 'SSO',
            'redirect_uris' => json_encode([OAuthTestHelper::REDIRECT_URI]),
            'scopes' => json_encode($scopes), 'is_active' => 1, 'created_at' => time(),
        ]);
        $client->save(false);
        return $client;
    }

    public function testWithoutTokenIsUnauthorized(ApiTester $I): void
    {
        $I->sendGet(self::BASE . 'oauth/userinfo');
        $I->seeResponseCodeIs(401);
        $I->seeHttpHeader('WWW-Authenticate', 'Bearer');
        $I->seeResponseContainsJson(['error' => 'invalid_token']);
    }

    public function testInvalidTokenIsUnauthorized(ApiTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer not-a-token');
        $I->sendGet(self::BASE . 'oauth/userinfo');
        $I->seeResponseCodeIs(401);
        $I->seeHttpHeader('WWW-Authenticate', 'Bearer error="invalid_token"');
    }

    public function testProfileAndEmailScopes(ApiTester $I): void
    {
        $client = $this->adminClient(['profile', 'email']);
        try {
            $tokens = OAuthTestHelper::issueTokens(2, $client->client_id, ['profile', 'email']);

            $I->haveHttpHeader('Authorization', 'Bearer ' . $tokens['access_token']);
            $I->sendGet(self::BASE . 'oauth/userinfo');
            $I->seeResponseCodeIs(200);
            $I->seeHttpHeader('Cache-Control', 'no-store');
            $I->seeResponseContainsJson([
                'sub' => User::findOne(['id' => 2])->guid,
                'preferred_username' => 'User1',
                'given_name' => 'Peter',
                'email' => 'user1@example.com',
            ]);
        } finally {
            $client->delete();
        }
    }

    public function testPostIsAccepted(ApiTester $I): void
    {
        $client = $this->adminClient(['email']);
        try {
            $tokens = OAuthTestHelper::issueTokens(2, $client->client_id, ['email']);

            $I->haveHttpHeader('Authorization', 'Bearer ' . $tokens['access_token']);
            $I->sendPost(self::BASE . 'oauth/userinfo');
            $I->seeResponseCodeIs(200);
            Assert::assertSame(['sub', 'email', 'email_verified'], array_keys(json_decode($I->grabResponse(), true)));
        } finally {
            $client->delete();
        }
    }

    public function testGrantWithoutUserinfoScopeIsForbidden(ApiTester $I): void
    {
        $client = $this->adminClient(['account:read']);
        try {
            $tokens = OAuthTestHelper::issueTokens(2, $client->client_id, ['account:read']);

            $I->haveHttpHeader('Authorization', 'Bearer ' . $tokens['access_token']);
            $I->sendGet(self::BASE . 'oauth/userinfo');
            $I->seeResponseCodeIs(403);
            $I->seeResponseContainsJson(['error' => 'insufficient_scope', 'scope' => 'profile email']);
        } finally {
            $client->delete();
        }
    }

    public function testFullGetsEveryClaim(ApiTester $I): void
    {
        $tokens = OAuthTestHelper::issueTokens(2);

        $I->haveHttpHeader('Authorization', 'Bearer ' . $tokens['access_token']);
        $I->sendGet(self::BASE . 'oauth/userinfo');
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['preferred_username' => 'User1', 'email' => 'user1@example.com']);
    }

    public function testDisabledUserIsUnauthorized(ApiTester $I): void
    {
        $client = $this->adminClient(['profile']);
        $user = User::findOne(['id' => 2]);
        try {
            $tokens = OAuthTestHelper::issueTokens(2, $client->client_id, ['profile']);
            $user->updateAttributes(['status' => User::STATUS_DISABLED]);

            $I->haveHttpHeader('Authorization', 'Bearer ' . $tokens['access_token']);
            $I->sendGet(self::BASE . 'oauth/userinfo');
            $I->seeResponseCodeIs(401);
        } finally {
            $user->updateAttributes(['status' => User::STATUS_ENABLED]);
            $client->delete();
        }
    }
}
