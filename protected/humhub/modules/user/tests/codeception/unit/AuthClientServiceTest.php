<?php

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
use tests\codeception\_support\HumHubDbTestCase;
use yii\authclient\BaseClient;

/**
 * User lookup of an auth client by the external ID stored in a user_auth record.
 */
class AuthClientServiceTest extends HumHubDbTestCase
{
    private const SOURCE_ID = 'test-source';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::findOne(['username' => 'User2']);
    }

    private function createClient(string|int $externalId): BaseClient
    {
        $client = new class extends BaseClient {
            protected function initUserAttributes()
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
