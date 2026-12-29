<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\tests\codeception\unit;

use humhub\modules\oauth\models\Client;
use humhub\modules\oauth\models\Grant;
use humhub\modules\oauth\Module;
use humhub\modules\oauth\services\GrantService;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class GrantServiceTest extends HumHubDbTestCase
{
    /**
     * @param string[] $scopes
     */
    private function createClient(string $type, array $scopes): Client
    {
        $client = new Client([
            'client_id' => bin2hex(random_bytes(16)),
            'type' => $type,
            'name' => 'Test ' . $type,
            'redirect_uris' => json_encode(['https://example.org/cb']),
            'scopes' => json_encode($scopes),
            'is_active' => 1,
            'created_at' => time(),
        ]);
        $this->assertTrue($client->save(false));
        return $client;
    }

    public function testSystemClientGrantIsUsableWithFullScope(): void
    {
        $service = new GrantService();
        $grant = $service->createOAuthGrant(User::findOne(['id' => 1]), Client::findByClientId(Client::SYSTEM_CLIENT_ID), ['full']);

        $this->assertNotEmpty($grant->guid);
        $this->assertTrue($service->isUsable($grant));
        $this->assertSame(['full'], $service->getEffectiveScopes($grant));
    }

    public function testAdminClientScopesAreIntersectedWithTheClientsAllowedScopes(): void
    {
        Module::instance()->settings->set('allowClients', true);
        $client = $this->createClient(Client::TYPE_ADMIN, ['content:read']);
        $service = new GrantService();

        $grant = $service->createOAuthGrant(User::findOne(['id' => 1]), $client, ['content:read', 'content:write', 'unknown:scope']);

        $this->assertSame(['content:read'], $service->getEffectiveScopes($grant));
    }

    public function testDisallowedClientTypesDisabledUsersAndExpiryMakeAGrantUnusable(): void
    {
        $service = new GrantService();
        $client = $this->createClient(Client::TYPE_ADMIN, ['content:read']);
        $grant = $service->createOAuthGrant(User::findOne(['id' => 1]), $client, ['content:read']);

        Module::instance()->settings->set('allowClients', false);
        $this->assertFalse($service->isUsable($grant));

        Module::instance()->settings->set('allowClients', true);
        $this->assertTrue($service->isUsable($grant));

        $grant->updateAttributes(['expires_at' => time() - 1]);
        $this->assertFalse($service->isUsable($grant));

        $grant->updateAttributes(['expires_at' => null]);
        User::findOne(['id' => 1])->updateAttributes(['status' => User::STATUS_DISABLED]);
        $this->assertFalse($service->isUsable(Grant::findOne(['id' => $grant->id])));
    }

    public function testGrantMaxLifetimeSetsTheExpiry(): void
    {
        Module::instance()->settings->set('grantMaxLifetimeDays', 30);
        $grant = (new GrantService())->createOAuthGrant(User::findOne(['id' => 1]), Client::findByClientId(Client::SYSTEM_CLIENT_ID), ['full']);

        $this->assertEqualsWithDelta(time() + 30 * 86400, $grant->expires_at, 5);
    }

    public function testRevokeDeletesTheGrant(): void
    {
        $service = new GrantService();
        $grant = $service->createOAuthGrant(User::findOne(['id' => 1]), Client::findByClientId(Client::SYSTEM_CLIENT_ID), ['full']);

        $service->revoke($grant);

        $this->assertNull(Grant::findOne(['id' => $grant->id]));
    }

    public function testEveryAdminClientMayUseOpenidConnect(): void
    {
        Module::instance()->settings->set('allowClients', true);
        $client = $this->createClient(Client::TYPE_ADMIN, ['profile']);
        $service = new GrantService();

        $this->assertSame(['profile', 'openid'], $service->getAllowedScopes($client));
        $grant = $service->createOAuthGrant(User::findOne(['id' => 1]), $client, ['openid', 'profile']);
        $this->assertSame(['openid', 'profile'], $service->getEffectiveScopes($grant));

        $this->assertSame(['full'], $service->getAllowedScopes(Client::findByClientId(Client::SYSTEM_CLIENT_ID)));
    }

    public function testOpenidIsNoScopeForTokens(): void
    {
        Module::instance()->settings->set('patScopes', json_encode(['openid', 'content:read']));

        $this->assertSame(['content:read'], (new GrantService())->getEffectiveScopes($this->createPatGrant(['openid', 'content:read'])));
    }

    /**
     * @param string[] $scopes
     */
    private function createPatGrant(array $scopes): Grant
    {
        $grant = new Grant(['user_id' => 1, 'type' => Grant::TYPE_PAT, 'name' => 'PAT']);
        $grant->setScopeIds($scopes);
        $this->assertTrue($grant->save(false));
        return $grant;
    }

    public function testPersonalAccessTokenScopesAreBoundedAndNeedTheSetting(): void
    {
        Module::instance()->settings->set('patScopes', json_encode(['content:read']));
        $service = new GrantService();
        $grant = $this->createPatGrant(['content:read', 'content:write']);

        $this->assertSame(['content:read'], $service->getEffectiveScopes($grant));

        Module::instance()->settings->set('allowPersonalAccessTokens', false);
        $this->assertFalse($service->isUsable($grant));
        Module::instance()->settings->set('allowPersonalAccessTokens', true);
        $this->assertTrue($service->isUsable($grant));
    }

    public function testATokenIssuedByAModuleIsNotBoundedByTheScopesForTokens(): void
    {
        Module::instance()->settings->set('patScopes', json_encode(['content:read']));
        $grant = $this->createPatGrant(['content:read', 'content:write']);
        $grant->updateAttributes(['issuer' => 'test-drive']);

        $this->assertSame(['content:read', 'content:write'], (new GrantService())->getEffectiveScopes($grant));
    }

    public function testTouchIsThrottled(): void
    {
        $service = new GrantService();
        $grant = $this->createPatGrant(['content:read']);

        $service->touch($grant);
        $first = $grant->last_used_at;
        $this->assertEqualsWithDelta(time(), $first, 5);

        $grant->updateAttributes(['last_used_at' => $first - 10]);
        $service->touch($grant);
        $this->assertSame($first - 10, $grant->last_used_at);

        $grant->updateAttributes(['last_used_at' => time() - GrantService::TOUCH_INTERVAL - 10]);
        $service->touch($grant);
        $this->assertEqualsWithDelta(time(), $grant->last_used_at, 5);
    }

    public function testInactiveClientAndDisabledAppMakeAGrantUnusable(): void
    {
        Module::instance()->settings->set('allowClients', true);
        $service = new GrantService();
        $client = $this->createClient(Client::TYPE_ADMIN, ['content:read']);
        $grant = $service->createOAuthGrant(User::findOne(['id' => 1]), $client, ['content:read']);
        $this->assertTrue($service->isUsable($grant));

        $client->updateAttributes(['is_active' => 0]);
        $this->assertFalse($service->isUsable(Grant::findOne(['id' => $grant->id])));

        $app = $service->createOAuthGrant(User::findOne(['id' => 1]), Client::findByClientId(Client::SYSTEM_CLIENT_ID), ['full']);
        Module::instance()->settings->set('allowApp', false);
        $this->assertFalse($service->isUsable($app));
    }

    public function testAUserHoldsOneGrantPerAdminClient(): void
    {
        Module::instance()->settings->set('allowClients', true);
        $service = new GrantService();
        $user = User::findOne(['id' => 1]);
        $client = $this->createClient(Client::TYPE_ADMIN, ['content:read', 'spaces:read']);
        $this->assertNull($service->findReusableGrant($user, $client));

        $older = $service->createOAuthGrant($user, $client, ['content:read']);
        $grant = $service->createOAuthGrant($user, $client, ['content:read']);
        $this->assertSame($grant->id, $service->findReusableGrant($user, $client)->id, 'the newest grant is continued');
        $this->assertNull($service->findReusableGrant(User::findOne(['id' => 2]), $client));

        $this->assertTrue($service->holdsScopes($grant, ['content:read']));
        $this->assertFalse($service->holdsScopes($grant, ['content:read', 'spaces:read']));
        $service->addScopes($grant, ['spaces:read']);
        $this->assertTrue($service->holdsScopes(Grant::findOne(['id' => $grant->id]), ['content:read', 'spaces:read']));

        $grant->updateAttributes(['expires_at' => time() - 1]);
        $this->assertSame($older->id, $service->findReusableGrant($user, $client)->id, 'an expired grant is not continued');
    }

    public function testTheAppGetsAGrantPerDevice(): void
    {
        $service = new GrantService();
        $user = User::findOne(['id' => 1]);
        $app = Client::findByClientId(Client::SYSTEM_CLIENT_ID);
        $service->createOAuthGrant($user, $app, ['full']);

        $this->assertNull($service->findReusableGrant($user, $app));
    }

    public function testAClientRestrictedToGroupsServesTheirMembersOnly(): void
    {
        Module::instance()->settings->set('allowClients', true);
        $service = new GrantService();
        $client = $this->createClient(Client::TYPE_ADMIN, ['content:read']);
        $admin = User::findOne(['id' => 1]); // group 1
        $user = User::findOne(['id' => 2]); // group 2
        $grant = $service->createOAuthGrant($user, $client, ['content:read']);
        $this->assertTrue($service->isClientAvailableTo($client, $user));

        $client->updateAttributes(['group_ids' => json_encode([1])]);
        $this->assertTrue($service->isClientAvailableTo($client, $admin));
        $this->assertFalse($service->isClientAvailableTo($client, $user));
        $this->assertFalse($service->isUsable(Grant::findOne(['id' => $grant->id])), 'a user outside the groups loses the access');

        $client->updateAttributes(['group_ids' => json_encode([1, 2])]);
        $this->assertTrue($service->isUsable(Grant::findOne(['id' => $grant->id])));

        // Members of a subgroup count for its parent group, not the other way round
        $editor = User::findOne(['id' => 2]);
        Group::findOne(['id' => 4])->addUser($editor); // "Editors", a subgroup of "Moderators" (3)
        $client->updateAttributes(['group_ids' => json_encode([3])]);
        $this->assertTrue($service->isClientAvailableTo($client, $editor));
        $client->updateAttributes(['group_ids' => json_encode([4])]);
        $this->assertTrue($service->isClientAvailableTo($client, $editor));
        $this->assertFalse($service->isClientAvailableTo($client, User::findOne(['id' => 3])), 'a member of the parent group only');

        // Only groups deleted since: nobody, the restriction does not lapse
        $client->updateAttributes(['group_ids' => json_encode([999])]);
        $this->assertFalse($service->isClientAvailableTo($client, $admin));
        $client->updateAttributes(['group_ids' => '[]']);
        $this->assertFalse($service->isClientAvailableTo($client, $admin));
    }
}
