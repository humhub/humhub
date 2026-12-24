<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\modules\user\tests\codeception\unit;

use humhub\modules\user\controllers\AuthController;
use humhub\modules\user\models\Auth;
use humhub\modules\user\models\User;
use humhub\modules\user\services\AuthClientService;
use humhub\modules\user\services\AutoMapResult;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\authclient\BaseClient;
use yii\helpers\Url;

/**
 * Linking a not yet known identity of an auth client to the user with the same e-mail address.
 */
class AuthClientAutoMapTest extends HumHubDbTestCase
{
    private const CLIENT_ID = 'test-client';

    private const EXTERNAL_ID = 'external-4711';

    /**
     * Addresses the collation utf8mb4_unicode_ci treats as equal to admin@example.com
     */
    private const LOOKALIKE_EMAILS = [
        'admin@exämple.com',
        'admin@examplé.com',
        'ａdmin@example.com',
        'admin@example.com ',
    ];

    private function createClient(string $email): BaseClient
    {
        $client = new class extends BaseClient {
            protected function initUserAttributes()
            {
                return [];
            }
        };
        $client->setId(self::CLIENT_ID);
        $client->setUserAttributes(['id' => self::EXTERNAL_ID, 'email' => $email]);
        Yii::$app->authClientCollection->setClient(self::CLIENT_ID, $client);

        return $client;
    }

    private function signIn(string $email): string
    {
        $controller = new AuthController('auth', Yii::$app->getModule('user'));

        return $controller->onAuthSuccess($this->createClient($email))->headers->get('location');
    }

    public function testSameEmailIsLinked(): void
    {
        // Admin has the ID 1 and the address admin@example.com
        $service = new AuthClientService($this->createClient('admin@example.com'));

        $this->assertSame(AutoMapResult::Mapped, $service->autoMapToExistingUser());
        $this->assertSame(1, $service->getUser()?->id);
    }

    public function testEmailDifferingInAsciiCaseIsLinked(): void
    {
        $service = new AuthClientService($this->createClient('Admin@Example.COM'));

        $this->assertSame(AutoMapResult::Mapped, $service->autoMapToExistingUser());
        $this->assertSame(1, $service->getUser()?->id);
    }

    public function testLookalikeEmailIsNotLinked(): void
    {
        foreach (self::LOOKALIKE_EMAILS as $email) {
            $service = new AuthClientService($this->createClient($email));

            $this->assertSame(AutoMapResult::Denied, $service->autoMapToExistingUser(), $email);
            $this->assertNull($service->getUser(), $email);
        }

        $this->assertFalse(Auth::find()->where(['source' => self::CLIENT_ID])->exists());
    }

    public function testEmailDifferingInNonAsciiCaseIsNotLinked(): void
    {
        // Only ASCII letters are lower-cased when an address is saved
        User::findOne(['username' => 'User2'])->updateAttributes(['email' => 'jürgen@example.com']);

        $service = new AuthClientService($this->createClient('jÜrgen@example.com'));

        $this->assertSame(AutoMapResult::Denied, $service->autoMapToExistingUser());
        $this->assertFalse(Auth::find()->where(['source' => self::CLIENT_ID])->exists());
    }

    public function testSameEmailSignsIn(): void
    {
        $this->logout();

        $this->signIn('Admin@example.com');

        $this->assertSame(1, Yii::$app->user->id);
    }

    public function testLookalikeEmailDoesNotSignIn(): void
    {
        $this->logout();

        foreach (self::LOOKALIKE_EMAILS as $email) {
            $this->assertStringEndsWith(Url::to(['/user/auth/login']), $this->signIn($email), $email);
            $this->assertTrue(Yii::$app->user->isGuest, $email);
        }

        $this->assertFalse(Auth::find()->where(['source' => self::CLIENT_ID])->exists());
    }
}
