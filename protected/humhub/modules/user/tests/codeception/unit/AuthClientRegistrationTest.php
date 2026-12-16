<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\unit;

use humhub\modules\user\controllers\AuthController;
use humhub\modules\user\controllers\RegistrationController;
use humhub\modules\user\models\User;
use humhub\modules\user\services\PendingAuthService;
use humhub\modules\user\source\GenericUserSource;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\authclient\BaseClient;
use yii\helpers\Url;

/**
 * Registration via an auth client of a user source if the user could not be created automatically.
 */
class AuthClientRegistrationTest extends HumHubDbTestCase
{
    private const CLIENT_ID = 'test-client';

    protected function setUp(): void
    {
        parent::setUp();

        Yii::$app->userSourceCollection->setUserSource('test-source', new class ([
            'id' => 'test-source',
            'allowedAuthClientIds' => [self::CLIENT_ID],
        ]) extends GenericUserSource {
            public function createUser(array $attributes): ?User
            {
                return null;
            }
        });
    }

    private function authenticate(): string
    {
        $client = new class extends BaseClient {
            protected function initUserAttributes(): array
            {
                return [];
            }
        };
        $client->setId(self::CLIENT_ID);
        $client->setUserAttributes(['id' => 'new-user', 'email' => 'new-user@example.com']);
        Yii::$app->authClientCollection->setClient(self::CLIENT_ID, $client);

        $controller = new AuthController('auth', Yii::$app->getModule('user'));

        return $controller->onAuthSuccess($client)->headers->get('location');
    }

    public function testRegistrationIsStartedIfSelfRegistrationIsDisabled(): void
    {
        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', false);

        $this->assertStringEndsWith(Url::to(['/user/registration']), $this->authenticate());
        $this->assertTrue((new PendingAuthService())->hasPending());
    }

    public function testRegistrationFormIsRenderedIfSelfRegistrationAndFormAreDisabled(): void
    {
        $module = Yii::$app->getModule('user');
        $module->settings->set('auth.anonymousRegistration', false);
        $showRegistrationForm = $module->showRegistrationForm;
        $module->showRegistrationForm = false;

        try {
            $this->authenticate();
            Yii::$app->request->setUrl(Url::to(['/user/registration']));
            Yii::$app->controller = new RegistrationController('registration', $module);
            $html = Yii::$app->controller->actionIndex();
        } finally {
            $module->showRegistrationForm = $showRegistrationForm;
        }

        $this->assertIsString($html);
        $this->assertStringContainsString('id="registration-form"', $html);
    }

    public function testRegistrationFormIsShownIfVisible(): void
    {
        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', true);

        $this->assertStringEndsWith(Url::to(['/user/registration']), $this->authenticate());
        $this->assertTrue((new PendingAuthService())->hasPending());
    }
}
