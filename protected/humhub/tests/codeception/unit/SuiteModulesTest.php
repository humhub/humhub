<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit;

use humhub\components\ModuleManager;
use humhub\models\ModuleEnabled;
use humhub\tests\codeception\unit\components\ModuleManagerTest;
use tests\codeception\_support\HumHubDbTestCase;
use tests\codeception\_support\SuiteModules;
use Yii;
use yii\base\Event;

class SuiteModulesTest extends HumHubDbTestCase
{
    private const MODULE_ROOT = __DIR__ . '/../_data/ModuleConfig';

    private array $aliases;
    private ModuleManager $moduleManager;

    protected function setUp(): void
    {
        parent::setUp();

        // The test modules are registered on a copy of the module manager, and their aliases dropped afterwards:
        // the tests that follow (e.g. ModuleManagerTest) expect them unknown.
        $this->aliases = Yii::$aliases;
        $this->moduleManager = Yii::$app->moduleManager;
        Yii::$app->set('moduleManager', clone $this->moduleManager);
    }

    protected function tearDown(): void
    {
        Yii::$app->setModule('module1', null);
        ModuleEnabled::deleteAll(['module_id' => ['module1', 'module-not-installed']]);
        Yii::$app->set('moduleManager', $this->moduleManager);
        Yii::$aliases = $this->aliases;

        parent::tearDown();
    }

    public function testModulesNotListedAreDisabled()
    {
        $this->enableTestModule('module1');
        (new ModuleEnabled(['module_id' => 'module-not-installed']))->save();
        $this->assertTrue(Event::hasHandlers(ModuleManagerTest::class, 'valid'));

        SuiteModules::enableOnly([]);

        $this->assertRecordNotExists(ModuleEnabled::tableName(), ['module_id' => ['module1', 'module-not-installed']]);
        $this->assertNull(Yii::$app->getModule('module1'));
        $this->assertNotContains('module1', array_keys(Yii::$app->moduleManager->getEnabledModules()));
        $this->assertFalse(Event::hasHandlers(ModuleManagerTest::class, 'valid'), 'handlers of the running application');

        // Core modules stay
        $this->assertNotNull(Yii::$app->getModule('comment'));
    }

    public function testListedModulesStayEnabled()
    {
        $this->enableTestModule('module1');

        SuiteModules::enableOnly(['module1']);

        $this->assertRecordExists(ModuleEnabled::tableName(), ['module_id' => 'module1']);
        $this->assertNotNull(Yii::$app->getModule('module1'));
        $this->assertTrue(Event::hasHandlers(ModuleManagerTest::class, 'valid'));

        SuiteModules::enableOnly([]);
    }

    private function enableTestModule(string $moduleId): void
    {
        Yii::$app->moduleManager->register(self::MODULE_ROOT . '/' . $moduleId);
        Yii::$app->moduleManager->getModule($moduleId)->getModuleService()->enable();
    }
}
