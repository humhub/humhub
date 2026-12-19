<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\unit;

use humhub\modules\user\models\Auth;
use humhub\modules\user\models\User;
use humhub\modules\user\services\AuthClientService;
use humhub\modules\user\services\AuthClientUserService;
use humhub\modules\user\source\GenericUserSource;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\authclient\BaseClient;

/**
 * User lookup of an auth client that has the same ID as its user source.
 */
class AuthClientServiceTest extends HumHubDbTestCase
{
    private const SOURCE_ID = 'test-source';

    private const EXTERNAL_ID = '3cd37aa1-5f0e-4b6c-9d0a-6f1c2e8b4a10';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Yii::$app->userSourceCollection->setUserSource(self::SOURCE_ID, new GenericUserSource([
            'id' => self::SOURCE_ID,
            'allowedAuthClientIds' => [self::SOURCE_ID],
        ]));

        // User2 has the ID 3
        $this->user = User::findOne(['username' => 'User2']);
        $this->user->updateAttributes(['user_source' => self::SOURCE_ID]);
    }

    private function createClient(string|int $externalId): BaseClient
    {
        $client = new class extends BaseClient {
            protected function initUserAttributes(): array
            {
                return [];
            }
        };
        $client->setId(self::SOURCE_ID);
        $client->setUserAttributes(['id' => $externalId]);

        return $client;
    }

    private function getUser(string|int $externalId): ?User
    {
        return (new AuthClientService($this->createClient($externalId)))->getUser();
    }

    private function link(User $user, string $externalId): void
    {
        $this->assertTrue((new Auth(['user_id' => $user->id, 'source' => self::SOURCE_ID, 'source_id' => $externalId]))->save());
    }

    public function testUserIsFoundByAuthRecord(): void
    {
        (new Auth(['user_id' => $this->user->id, 'source' => self::SOURCE_ID, 'source_id' => self::EXTERNAL_ID]))->save();

        $this->assertSame($this->user->id, $this->getUser(self::EXTERNAL_ID)?->id);
    }

    public function testExternalIdIsNotUsedAsUserId(): void
    {
        // MySQL compares the ID '3cd37aa1-...' with the integer column user.id as 3
        $this->assertNull($this->getUser(self::EXTERNAL_ID));
    }

    public function testNumericExternalIdIsNotUsedAsUserId(): void
    {
        // e.g. the LDAP uidNumber or an employee number
        $this->assertNull($this->getUser('3'));
    }

    public function testIntegerExternalIdIsFound(): void
    {
        // e.g. GitHub reports the user ID as an integer
        $this->link($this->user, '4711');

        $this->assertSame($this->user->id, $this->getUser(4711)?->id);
    }

    public function testExternalIdDifferingInAsciiCaseIsFound(): void
    {
        $this->link($this->user, 'muller');

        $this->assertSame($this->user->id, $this->getUser('Muller')?->id);
    }

    public function testLookalikeExternalIdIsNotFound(): void
    {
        $this->link($this->user, 'muller');

        // The collation utf8mb4_unicode_ci treats all of them as equal to "muller"
        foreach (['müller', 'ｍuller', 'muller '] as $externalId) {
            $this->assertNull($this->getUser($externalId), $externalId);
        }
    }

    public function testLookalikeExternalIdsAreFoundForTheirOwnUsers(): void
    {
        $other = User::findOne(['username' => 'User3']);
        $this->link($this->user, 'muller');
        $this->link($other, 'müller');

        $this->assertSame($this->user->id, $this->getUser('muller')?->id);
        $this->assertSame($other->id, $this->getUser('müller')?->id);
    }

    public function testAddKeepsTheLinkOfALookalikeExternalId(): void
    {
        $other = User::findOne(['username' => 'User3']);
        $this->link($this->user, 'muller');

        (new AuthClientUserService($other))->add($this->createClient('müller'));

        $this->assertTrue(Auth::find()->where(['user_id' => $this->user->id, 'source' => self::SOURCE_ID])->exists());
        $this->assertSame($this->user->id, $this->getUser('muller')?->id);
        $this->assertSame($other->id, $this->getUser('müller')?->id);
    }
}
