<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components\bootstrap;

use humhub\commands\CacheController;
use humhub\commands\CronController;
use humhub\commands\SettingsController;
use humhub\components\bootstrap\ModuleAutoLoader;
use ReflectionMethod;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

/**
 * @see \humhub\components\console\WithoutModuleAutoload
 * @since 1.20
 */
class WithoutModuleAutoloadTest extends HumHubDbTestCase
{
    private array $argv = [];

    private array $controllerMap = [];

    protected function _before(): void
    {
        parent::_before();

        $this->argv = $_SERVER['argv'] ?? [];
        $this->controllerMap = Yii::$app->controllerMap;

        Yii::$app->controllerMap['cache'] = CacheController::class;
        Yii::$app->controllerMap['settings'] = SettingsController::class;
        Yii::$app->controllerMap['cron'] = CronController::class;
    }

    protected function _after(): void
    {
        $_SERVER['argv'] = $this->argv;
        Yii::$app->controllerMap = $this->controllerMap;

        parent::_after();
    }

    public function testAnnotatedControllerSkipsTheModules(): void
    {
        $this->assertTrue($this->skipsModules('settings/list'));
        $this->assertTrue($this->skipsModules('cache/flush-all'));
    }

    public function testExceptedActionLoadsTheModules(): void
    {
        $this->assertFalse($this->skipsModules('cache/warm'));
    }

    public function testRouteWithoutActionChecksTheDefaultAction(): void
    {
        $this->assertTrue($this->skipsModules('cache'));
    }

    public function testControllerWithoutAttributeLoadsTheModules(): void
    {
        $this->assertFalse($this->skipsModules('cron/run'));
    }

    private function skipsModules(string $route): bool
    {
        $_SERVER['argv'] = ['yii', $route];

        return (new ReflectionMethod(ModuleAutoLoader::class, 'hasWithoutModuleAutoloadAttribute'))->invoke(null);
    }
}
