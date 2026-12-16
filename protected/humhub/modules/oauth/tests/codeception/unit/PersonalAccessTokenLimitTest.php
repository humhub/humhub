<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\tests\codeception\unit;

use humhub\helpers\EnvHelper;
use humhub\modules\oauth\models\Grant;
use humhub\modules\oauth\Module;
use humhub\modules\oauth\services\PersonalAccessTokenService;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use yii\log\Logger;

class PersonalAccessTokenLimitTest extends HumHubDbTestCase
{
    protected function _after(): void
    {
        Module::instance()->maxPersonalAccessTokensPerUser = null;
        Module::instance()->settings->delete('maxPersonalAccessTokensPerUser');
        Grant::deleteAll();
        parent::_after();
    }

    public function testPrecedence(): void
    {
        $module = Module::instance();
        $this->assertSame(10, $module->getMaxPersonalAccessTokensPerUser());

        $module->settings->set('maxPersonalAccessTokensPerUser', 5);
        $this->assertSame(5, $module->getMaxPersonalAccessTokensPerUser());

        $module->maxPersonalAccessTokensPerUser = 2;
        $this->assertTrue($module->isMaxPersonalAccessTokensPerUserConfigured());
        $this->assertSame(2, $module->getMaxPersonalAccessTokensPerUser());

        // 0 in the configuration is a value, not "unset"
        $module->maxPersonalAccessTokensPerUser = 0;
        $this->assertSame(0, $module->getMaxPersonalAccessTokensPerUser());
    }

    public function testANegativeValueIsInvalidAndUsesTheDefault(): void
    {
        static::logInitialize();
        $module = Module::instance();
        $module->settings->set('maxPersonalAccessTokensPerUser', 7);
        $module->maxPersonalAccessTokensPerUser = -1;
        $this->assertSame(10, $module->getMaxPersonalAccessTokensPerUser());
        static::assertLog('Invalid maxPersonalAccessTokensPerUser -1, using the default.', Logger::LEVEL_WARNING, ['oauth']);

        $module->maxPersonalAccessTokensPerUser = null;
        $module->settings->set('maxPersonalAccessTokensPerUser', -5);
        $this->assertSame(10, $module->getMaxPersonalAccessTokensPerUser());
    }

    public function testTheEnvironmentVariableSetsTheProperty(): void
    {
        $config = EnvHelper::toConfig(['HUMHUB_CONFIG__MODULES__OAUTH__MAX_PERSONAL_ACCESS_TOKENS_PER_USER' => '5']);
        $this->assertEquals(5, $config['modules']['oauth']['maxPersonalAccessTokensPerUser']);
    }

    public function testOnlyUnexpiredTokensCount(): void
    {
        $user = User::findOne(['id' => 2]);
        $service = new PersonalAccessTokenService();
        Module::instance()->maxPersonalAccessTokensPerUser = 2;

        [, $first] = $service->create($user, 'a', ['content:read'], 30);
        $this->assertFalse($service->hasReachedLimit($user));
        [, $second] = $service->create($user, 'b', ['content:read'], 30);
        $this->assertTrue($service->hasReachedLimit($user));
        $this->assertFalse($service->hasReachedLimit(User::findOne(['id' => 3])));

        $first->updateAttributes(['expires_at' => time() - 10]);
        $this->assertFalse($service->hasReachedLimit($user));

        Module::instance()->maxPersonalAccessTokensPerUser = 0;
        $second->updateAttributes(['expires_at' => null]);
        $service->create($user, 'c', ['content:read'], 30);
        $this->assertFalse($service->hasReachedLimit($user));
    }
}
