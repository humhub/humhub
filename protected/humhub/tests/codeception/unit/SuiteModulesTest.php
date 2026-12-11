<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit;

use humhub\components\ModuleManager;
use humhub\models\ModuleEnabled;
use humhub\tests\codeception\unit\components\ModuleManagerTest;
use ReflectionProperty;
use tests\codeception\_support\HumHubDbTestCase;
use tests\codeception\_support\SuiteModules;
use Yii;
use yii\base\Event;

class SuiteModulesTest extends HumHubDbTestCase
{
    private const MODULE_ROOT = __DIR__ . '/../_data/ModuleConfig';

    /**
     * The handler that module1's config.php attaches.
     */
    private const HANDLER = [ModuleManagerTest::class, 'handleEvent'];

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
        Event::off(ModuleManagerTest::class, 'valid', self::HANDLER);
        Yii::$app->setModule('module1', null);
        ModuleEnabled::deleteAll(['module_id' => ['module1', 'module-not-installed']]);
        Yii::$app->set('moduleManager', $this->moduleManager);
        Yii::$aliases = $this->aliases;

        parent::tearDown();
    }

    public function testModulesNotListedAreDisabled(): void
    {
        $this->enableTestModule('module1');
        (new ModuleEnabled(['module_id' => 'module-not-installed']))->save();
        $this->assertSame(1, $this->countHandlers());

        SuiteModules::enableOnly([]);

        $this->assertRecordNotExists(ModuleEnabled::tableName(), ['module_id' => ['module1', 'module-not-installed']]);
        $this->assertNull(Yii::$app->getModule('module1'));
        $this->assertNotContains('module1', array_keys(Yii::$app->moduleManager->getEnabledModules()));
        $this->assertSame(0, $this->countHandlers(), 'handlers of the running application');

        // Core modules stay
        $this->assertInstanceOf(\yii\base\Module::class, Yii::$app->getModule('comment'));
    }

    public function testListedModuleIsEnabled(): void
    {
        Yii::$app->moduleManager->register(self::MODULE_ROOT . '/module1');

        SuiteModules::enableOnly(['module1']);

        $this->assertRecordExists(ModuleEnabled::tableName(), ['module_id' => 'module1']);
        $this->assertInstanceOf(\yii\base\Module::class, Yii::$app->getModule('module1'));
        $this->assertSame(1, $this->countHandlers());
    }

    public function testListedModulesStayEnabledOnce(): void
    {
        // As in a functional suite: the module is enabled when the application of the test boots.
        $this->enableTestModule('module1');

        SuiteModules::enableOnly(['module1']);
        SuiteModules::enableOnly(['module1']);

        $this->assertRecordExists(ModuleEnabled::tableName(), ['module_id' => 'module1']);
        $this->assertInstanceOf(\yii\base\Module::class, Yii::$app->getModule('module1'));
        $this->assertSame(1, $this->countHandlers(), 'the handlers are attached once');
    }

    public function testListedModuleWithoutRecordGetsItBack(): void
    {
        // Registered in the running application, but its record is gone
        // (e.g. a fixture emptied `module_enabled` after the boot).
        $this->enableTestModule('module1');
        ModuleEnabled::deleteAll(['module_id' => 'module1']);

        SuiteModules::enableOnly(['module1']);

        $this->assertRecordExists(ModuleEnabled::tableName(), ['module_id' => 'module1']);
        $this->assertContains('module1', array_keys(Yii::$app->moduleManager->getEnabledModules()));
        $this->assertSame(1, $this->countHandlers(), 'the handlers are attached once');
    }

    private function enableTestModule(string $moduleId): void
    {
        Yii::$app->moduleManager->register(self::MODULE_ROOT . '/' . $moduleId);
        Yii::$app->moduleManager->getModule($moduleId)->getModuleService()->enable();
    }

    /**
     * Number of times module1's handler is attached.
     */
    private function countHandlers(): int
    {
        $events = (new ReflectionProperty(Event::class, '_events'))->getValue();

        return count(array_filter(
            $events['valid'][ModuleManagerTest::class] ?? [],
            static fn(array $handler): bool => $handler[0] === self::HANDLER,
        ));
    }
}
