<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2023 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

/** @noinspection UnknownInspectionInspection */

namespace humhub\tests\codeception\unit\components;

use humhub\components\InstallationState;
use humhub\components\ModuleEvent;
use humhub\components\ModuleManager;
use humhub\exceptions\InvalidArgumentTypeException;
use humhub\models\ModuleEnabled;
use humhub\modules\admin\events\ModulesEvent;
use humhub\modules\content\models\stream\StreamQuery;
use humhub\modules\stream\models\StreamQuery as DeprecatedStreamQuery;
use humhub\services\ModuleDiscoveryService;
use humhub\services\ModuleService;
use humhub\tests\codeception\unit\ModuleAutoLoaderTest;
use PharData;
use Some\Name\Space\module1\Module as Module1;
use Some\Name\Space\module2\Module as Module2;
use Some\Name\Space\moduleWithMigration\Module as ModuleWithMigration;
use SplFileInfo;
use tests\codeception\_support\HumHubDbTestCase;
use Throwable;
use Yii;
use yii\base\ErrorException;
use yii\base\Event;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\caching\ArrayCache;
use yii\db\StaleObjectException;
use yii\helpers\FileHelper;
use yii\log\Logger;
use yii\web\ServerErrorHttpException;

require_once __DIR__ . '/bootstrap/ModuleAutoLoaderTest.php';

/**
 * @since 1.15
 */
class ModuleManagerTest extends HumHubDbTestCase
{
    private static int $moduleDirCount;
    private static array $moduleDirList;
    private static ?array $moduleEnabledList = null;
    private static string $appModuleRoot;
    private static string $coreModuleRoot;
    private static string $testModuleRoot;
    private ?ModuleManagerMock $moduleManager = null;
    private ?string $moduleId = null;
    private ?array $config = null;
    private ?string $moduleClass = null;
    private ?string $moduleNS = null;
    private static array $aliases;
    private static int $deprecatedEventHandlerCalls = 0;
    private static ModuleManager $originalModuleManager;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        static::$testModuleRoot = dirname(__DIR__, 2) . '/_data/ModuleConfig';
        static::$coreModuleRoot = dirname(__DIR__, 4) . '/modules';
        static::$appModuleRoot = dirname(__DIR__, 5) . '/modules';

        static::$moduleDirCount = 0;
        static::$moduleDirList = [];

        $dh = opendir($appModuleRoot = static::$appModuleRoot);

        while (false !== ($filename = readdir($dh))) {
            if ($filename !== '.' && $filename !== '..' && is_dir("$appModuleRoot/$filename")) {
                static::$moduleDirCount++;

                $config_file = new SplFileInfo("$appModuleRoot/$filename/config.php");
                $config_file = new SplFileInfo($config_file->getRealPath());

                if (!$config_file->isFile() || !$config_file->isReadable()) {
                    continue;
                }

                $config = include $config_file->getPathname();

                if (!is_array($config)) {
                    continue;
                }

                static::$moduleDirList[$config['id']] = $config['class'];
            }
        }
    }

    protected function tearDown(): void
    {
        $this->reset();

        try {
            Yii::$app->set('moduleManager', static::$originalModuleManager);
        } catch (InvalidConfigException) {
        }

        parent::tearDown();
    }

    protected function setUp(): void
    {
        static::$aliases = Yii::$aliases;
        static::$originalModuleManager = Yii::$app->moduleManager;

        $this->reset();

        $this->config = null;
        $this->moduleId = null;
        $this->moduleClass = null;
        $this->moduleNS = null;

        parent::setUp();
    }

    public function testBasics(): void
    {
        static::assertEquals(
            [],
            $this->moduleManager->myModules(),
            __FUNCTION__ . '.' . 'myModules()',
        );
        static::assertEquals(
            [],
            $this->moduleManager->myCoreModules(),
            __FUNCTION__ . '.' . 'myCoreModules()',
        );
        static::assertEquals(
            static::$moduleEnabledList,
            $this->moduleManager->myEnabledModules(),
            __FUNCTION__ . '.' . 'myEnabledModules()',
        );
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testGetModule(): void
    {
        $this->moduleId = 'non-existing-module';

        static::assertNull($this->moduleManager->getModule($this->moduleId, false));

        $this->expectException(Exception::class);
        $this->expectExceptionMessage(
            'Could not find/load requested module: ' . $this->moduleId,
        );

        $this->moduleManager->getModule($this->moduleId);
    }

    public function testGetModuleIdByClass(): void
    {
        $this->moduleManager->register(static::$testModuleRoot . '/module1');
        $this->moduleManager->register(static::$testModuleRoot . '/module2');

        // The module class itself, and any class below the module's namespace
        $this->assertSame('module1', $this->moduleManager->getModuleIdByClass(Module1::class));
        $this->assertSame('module2', $this->moduleManager->getModuleIdByClass(Module2::class));
        $this->assertSame('module1', $this->moduleManager->getModuleIdByClass('Some\Name\Space\module1\widgets\Anything'));

        // A prefix of a namespace is not that namespace
        $this->assertNull($this->moduleManager->getModuleIdByClass('Some\Name\Space\module10\Module'));

        // Classes outside every registered module
        $this->assertNull($this->moduleManager->getModuleIdByClass(self::class));
        $this->assertNull($this->moduleManager->getModuleIdByClass(\yii\web\Controller::class));

        // Core modules declare no namespace; theirs is implied by the module class
        $this->assertSame('space', Yii::$app->moduleManager->getModuleIdByClass(\humhub\modules\space\assets\SpaceVueAsset::class));
        $this->assertSame('space', Yii::$app->moduleManager->getModuleIdByClass(\humhub\modules\space\modules\manage\Module::class));
    }

    /**
     * The id may come from a request (e.g. `moduleId`), so it is never used as a path to load a module from.
     *
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testGetModuleDoesNotLoadModuleFromPath(): void
    {
        $basePath = static::$testModuleRoot . '/module1';
        static::assertFileExists($basePath . '/config.php');

        static::assertNull($this->moduleManager->getModule($basePath, false));
        static::assertEquals([], $this->moduleManager->myModules());
        static::assertFalse(Yii::getAlias('@module1', false));

        // A module in a directory is loaded by registering it
        static::assertInstanceOf(
            Module1::class,
            $this->moduleManager->getModule($this->moduleManager->register($basePath)),
        );

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Could not find/load requested module: invalid module id');

        $this->moduleManager->getModule($basePath);
    }

    /**
     * Only letters, digits, `_` and `-` form a module id; anything else is no module, also before any lookup.
     *
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testGetModuleRefusesInvalidIds(): void
    {
        foreach (["module1\n", 'module.1', '../module1', 'module 1', 'phar:', ''] as $id) {
            static::assertNull($this->moduleManager->getModule($id, false), var_export($id, true));
        }
    }

    /**
     * A path into an archive (`phar://`) must not include the `config.php` found there.
     *
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testGetModuleDoesNotIncludeConfigFromPharPath(): void
    {
        if (!class_exists(PharData::class)) {
            static::markTestSkipped('The phar extension is not available.');
        }

        $archive = Yii::getAlias('@runtime/' . uniqid('module-manager-test-') . '.tar');
        (new PharData($archive))->addFromString(
            'module/config.php',
            '<?php $GLOBALS["moduleManagerTestPharConfigIncluded"] = true; '
            . 'return ["id" => "pharModule", "class" => ' . var_export(Module1::class, true) . '];',
        );
        $id = 'phar://' . $archive . '/module';
        unset($GLOBALS['moduleManagerTestPharConfigIncluded']);

        try {
            static::assertFileExists($id . '/config.php');

            $module = $this->moduleManager->getModule($id, false);

            static::assertArrayNotHasKey('moduleManagerTestPharConfigIncluded', $GLOBALS);
            static::assertNull($module);
            static::assertEquals([], $this->moduleManager->myModules());
        } finally {
            unset($GLOBALS['moduleManagerTestPharConfigIncluded']);
            FileHelper::unlink($archive);
        }
    }

    /**
     * A module entry of the configuration file has no class until the module is registered,
     * e.g. in console commands that don't load third-party modules.
     *
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testGetModuleWithOnlyConfigFileEntry(): void
    {
        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        // Marked as enabled first, so that reset() also removes the entry from the application
        $this->moduleManager->myEnabledModules()[] = $this->moduleId;
        Yii::$app->setModule($this->moduleId, ['defaultRoute' => 'custom']);

        static::assertNull($this->moduleManager->getModule($this->moduleId, false));

        // The configuration file entry still applies once the module is registered
        $this->moduleManager->register($basePath, $config);

        $module = $this->moduleManager->getModule($this->moduleId);
        static::assertInstanceOf(Module1::class, $module);
        static::assertEquals('custom', $module->defaultRoute);
    }

    public function testRegisterNonExistingModulePath(): void
    {
        $basePath = static::$testModuleRoot . '/nonExistingModule';

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(
            'Module configuration requires an id and class attribute: ' . $basePath,
        );

        $this->moduleManager->register($basePath);
    }

    public function testRegisterInvalidModuleConfig(): void
    {
        $basePath = static::$testModuleRoot . '/nonExistingModule';

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(
            'Module configuration requires an id and class attribute: ' . $basePath,
        );

        $this->moduleManager->register($basePath, ['foo' => 'bar']);
    }

    public function testRegisterInvalidModuleConfigFromPath(): void
    {
        $basePath = static::$testModuleRoot . '/invalidModule1';

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(
            'Module configuration requires an id and class attribute: ' . $basePath,
        );

        $this->moduleManager->register($basePath);
    }

    public function testRegisterInvalidModuleConfigFromPathWithProvidedInvalidConfig(): void
    {
        $basePath = static::$testModuleRoot . '/invalidModule1';

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(
            'Module configuration requires an id and class attribute: ' . $basePath,
        );

        $this->moduleManager->register($basePath, ['foo' => 'bar']);
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testRegisterValidModuleConfig(): void
    {
        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        $this->registerModule($basePath, $config);

        static::assertEquals(
            [],
            $this->moduleManager->getModules([
                'includeCoreModules' => true,
                'enabled' => true,
                'returnClass' => true,
            ]),
            __FUNCTION__ . '.' . 'getModules()',
        );
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testRegisterValidModuleConfigFromPath(): void
    {
        [$basePath] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        $this->registerModule($basePath, null);
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testRegisterEnabledModuleConfig(): void
    {
        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        $this->registerModuleAsEnabled($basePath, $config);

        $this->assertModuleActive();
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testRegisterIncompatibleEnabledModuleConfig(): void
    {
        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/invalidModule2');

        $this->registerModuleAsEnabled($basePath, $config);

        $this->assertModuleNotActive();
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testRegisterInstallerModuleWhenInstalled(): void
    {
        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/installerModule');

        static::assertTrue(Yii::$app->installationState->hasState(InstallationState::STATE_INSTALLED));

        $this->registerModule($basePath, $config, false);

        $this->assertModuleNotActive();
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testRegisterInstallerModuleWhenNotInstalled(): void
    {
        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/installerModule');

        Yii::$app->installationState->setUninstalled();
        $this->registerModule($basePath, $config, true);

        $this->assertModuleActive();

        static::assertFalse($this->moduleManager->isCoreModule($this->moduleId));
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testRegisterCoreModule(): void
    {
        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/coreModule');

        $this->registerModule($basePath, $config, true);

        $this->assertModuleActive();
    }

    public function testInvalidEventConfigEmpty(): void
    {
        $this->runEventExceptionTest(null, null);
        $this->runEventExceptionTest('', null);
        $this->runEventExceptionTest([], null);
    }

    public function testInvalidEventConfigAsString(): void
    {
        $this->runEventExceptionTest('wrong', 'events must be traversable');
    }

    public function testInvalidEventConfigNotArrayAccess(): void
    {
        $this->runEventExceptionTest([
            'invalid1',
        ], 'event configuration must be an array or implement \\ArrayAccess');
    }

    public function testInvalidEventConfigMissingClass(): void
    {
        $this->runEventExceptionTest([
            [
                'event' => 'invalid1',
            ],
        ], "required property 'class' missing!");
    }

    public function testInvalidEventConfigMissingEvent(): void
    {
        $this->runEventExceptionTest([
            [
                'class' => self::class,
            ],
        ], "required property 'event' missing!");
    }

    public function testInvalidEventConfigMissingCallback(): void
    {
        $this->runEventExceptionTest([
            [
                'class' => self::class,
                'event' => 'invalid1',
            ],
        ], "required property 'callback' missing!");
    }

    public function testInvalidEventConfigInvalidCallbackAsClosure(): void
    {
        $this->runEventExceptionTest([
            [
                'class' => self::class,
                'event' => 'invalid1',
                'callback' => static function (): void {
                },
            ],
        ], "property 'callback' must be a callable defined in the array-notation denoting a method of a class");
    }

    public function testInvalidEventConfigInvalidCallbackWithEmptyClass(): void
    {
        $this->runEventExceptionTest([
            [
                'class' => self::class,
                'event' => 'invalid1',
                'callback' => [null, 'test'],
            ],
        ], "class '' does not exist.");
    }

    public function testInvalidEventConfigInvalidCallbackWithNonExistingClass(): void
    {
        $this->runEventExceptionTest([
            [
                'class' => self::class,
                'event' => 'invalid1',
                'callback' => ['someClass'],
            ],
        ], "class 'someClass' does not exist.");
    }

    public function testInvalidEventConfigInvalidCallbackWithNonExistingMethod(): void
    {
        $this->runEventExceptionTest(
            [
                [
                    'class' => self::class,
                    'event' => 'invalid1',
                    'callback' => [self::class, 'someMethod'],
                ],
            ],
            "class 'humhub\\tests\\codeception\\unit\\components\\ModuleManagerTest' does not have a method called 'someMethod",
        );
    }

    /**
     * An event registered on a deprecated shim class has to end up on the class that replaced it.
     * Event::trigger() walks the parents of the sender upwards, so a handler left on the shim -
     * a child of the new class - would never be reached.
     *
     * @since 1.20
     */
    public function testEventOnDeprecatedShimClassIsRegisteredOnItsReplacement(): void
    {
        self::$deprecatedEventHandlerCalls = 0;

        $this->moduleManager = new ModuleManagerMock();

        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        $this->moduleManager->myEnabledModules()[] = $this->moduleId;

        unset($config['namespace']);

        $config['strict'] = true;
        $config['events'] = [
            [
                'class' => DeprecatedStreamQuery::class,
                'event' => StreamQuery::EVENT_BEFORE_FILTER,
                'callback' => [self::class, 'onDeprecatedEvent'],
            ],
        ];

        $this->moduleManager->register($basePath, $config);

        try {
            Event::trigger(StreamQuery::class, StreamQuery::EVENT_BEFORE_FILTER);

            $this->assertSame(1, self::$deprecatedEventHandlerCalls);
        } finally {
            Event::off(StreamQuery::class, StreamQuery::EVENT_BEFORE_FILTER);
        }
    }

    public static function onDeprecatedEvent(): void
    {
        self::$deprecatedEventHandlerCalls++;
    }

    /**
     * @throws Exception
     */
    public function testGetEnabledModules(): void
    {
        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        $this->registerModule($basePath, $config);

        static::assertEquals([], $this->moduleManager->getEnabledModules([
            'returnClass' => true,
        ]));

        $this->reset();

        $this->registerModuleAsEnabled($basePath, $config);

        static::assertEquals([$this->moduleId => $this->moduleClass], $this->moduleManager->getEnabledModules([
            'returnClass' => true,
        ]));

        $moduleManager = Yii::$app->moduleManager;

        static::assertIsArray($modules = $moduleManager->getEnabledModules([
            'includeCoreModules' => true,
            'enabled' => false,
            'returnClass' => true,
        ]));

        // Workaround for internal SaaS core module
        unset($modules['hostinginfo']);

        $locallyEnabledModules = array_intersect_key(static::$moduleDirList, array_flip(
            ModuleEnabled::find()->select('module_id')->column(),
        ));

        $expected = array_merge(
            [],
            array_flip(ModuleAutoLoaderTest::EXPECTED_CORE_MODULES),
            $locallyEnabledModules,
        );

        static::assertEquals($expected, $modules);

        static::assertIsArray($modules = $moduleManager->getEnabledModules([
            'enabled' => false,
            'returnClass' => true,
        ]));

        static::assertEquals($locallyEnabledModules, $modules);
    }

    /**
     * @throws InvalidConfigException
     * @throws Exception
     */
    public function testCanRemoveModule(): void
    {
        $this->skipIfMarketplaceNotEnabled();

        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        // cannot be removed, since it does not exist
        static::assertFalse($this->moduleManager->getModule($this->moduleId, false)?->getModuleService()->canRemove() ?? false);

        $module = $this->registerModuleAsEnabled($basePath, $config);

        static::assertTrue($module->getModuleService()->canRemove());

        $module->setBasePath(static::$coreModuleRoot . '/admin');

        // cannot be removed, since it does not exist within the marketplace dir
        static::assertFalse($module->getModuleService()->canRemove());

        // a sibling directory sharing the marketplace dir as name prefix is not within it
        $sibling = static::$testModuleRoot . '_sibling';
        FileHelper::createDirectory($sibling);
        $module->setBasePath($sibling);
        static::assertFalse($module->getModuleService()->canRemove());
        FileHelper::removeDirectory($sibling);
    }

    /**
     * @throws Exception
     * @throws ErrorException
     * @throws InvalidConfigException
     */
    public function testRemoveModuleOutsideMarketplaceDirectory(): void
    {
        $this->skipIfMarketplaceNotEnabled();

        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        $module = $this->registerModuleAsEnabled($basePath, $config);

        $tmp = $this->createTempDir();
        $module->setBasePath($tmp);

        try {
            (new ModuleService($module))->remove(false);
            static::fail('Module outside of the marketplace directory must not be removed.');
        } catch (Exception $e) {
            static::assertStringContainsString('cannot be removed', $e->getMessage());
        }

        static::assertDirectoryExists($tmp);
        FileHelper::removeDirectory($tmp);
    }

    /**
     * @throws Exception
     * @throws ErrorException
     * @throws InvalidConfigException
     */
    public function testRemoveModule(): void
    {
        $this->skipIfMarketplaceNotEnabled();

        $oldMM = Yii::$app->moduleManager;
        Yii::$app->set('moduleManager', $this->moduleManager);

        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        $module = $this->registerModuleAsEnabled($basePath, $config);

        // treat the temp dir as the marketplace dir, so the module may be removed
        Yii::setAlias(Yii::$app->getModule('marketplace')->modulesPath, sys_get_temp_dir());

        $tmp = $this->createTempDir();
        $module->setBasePath($tmp);

        static::assertTrue($this->moduleManager->createBackup);
        $backup = (new ModuleService($module))->remove(false);

        static::assertDirectoryDoesNotExist($tmp);
        static::assertDirectoryExists($backup);

        FileHelper::removeDirectory($backup);

        $this->moduleManager->createBackup = false;

        $tmp = $this->createTempDir();
        $module->setBasePath($tmp);

        $backup = (new ModuleService($module))->remove(false);

        static::assertNull($backup);
        static::assertDirectoryExists($tmp);

        FileHelper::removeDirectory($tmp);

        Yii::$app->set('moduleManager', $oldMM);
    }

    /**
     * @noinspection MissedFieldInspection
     */
    /**
     * @throws Throwable
     * @throws InvalidConfigException
     * @throws StaleObjectException
     * @throws Exception
     */
    public function testEnableAndDisableModules(): void
    {
        $oldMM = Yii::$app->moduleManager;
        Yii::$app->set('moduleManager', $this->moduleManager);

        $this->moduleManager->on(ModuleManager::EVENT_BEFORE_MODULE_ENABLE, $this->handleEvent(...));
        $this->moduleManager->on(ModuleManager::EVENT_AFTER_MODULE_ENABLE, $this->handleEvent(...));
        $this->moduleManager->on(ModuleManager::EVENT_BEFORE_MODULE_DISABLE, $this->handleEvent(...));
        $this->moduleManager->on(ModuleManager::EVENT_AFTER_MODULE_DISABLE, $this->handleEvent(...));

        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        static::assertRecordCount(0, ModuleEnabled::tableName(), ['module_id' => $this->moduleId]);

        $module = $this->registerModule($basePath, $config);

        static::assertRecordCount(0, ModuleEnabled::tableName(), ['module_id' => $this->moduleId]);

        $module->getModuleService()->enable();

        static::assertRecordCount(1, ModuleEnabled::tableName(), ['module_id' => $this->moduleId]);

        /** @noinspection MissedFieldInspection */
        $this->assertEvents([
            [
                'class' => ModuleEvent::class,
                'event' => 'beforeModuleEnabled',
                'sender' => $this->moduleManager,
                'data' => null,
                'handled' => false,
                'module' => ['module1' => Module1::class],
            ],
            [
                'class' => ModuleEvent::class,
                'event' => 'afterModuleEnabled',
                'sender' => $this->moduleManager,
                'data' => null,
                'handled' => false,
                'module' => ['module1' => Module1::class],
            ],
        ]);

        $module->getModuleService()->disable();

        static::assertCount(count(static::$moduleEnabledList), $this->moduleManager->myEnabledModules());
        static::assertRecordCount(0, ModuleEnabled::tableName(), ['module_id' => $this->moduleId]);
        static::assertNull(Yii::$app->getModule($this->moduleId));

        /** @noinspection MissedFieldInspection */
        $this->assertEvents([
            [
                'class' => ModuleEvent::class,
                'event' => 'beforeModuleDisabled',
                'sender' => $this->moduleManager,
                'data' => null,
                'handled' => false,
                'module' => ['module1' => Module1::class],
            ],
            [
                'class' => ModuleEvent::class,
                'event' => 'afterModuleDisabled',
                'sender' => $this->moduleManager,
                'data' => null,
                'handled' => false,
                'module' => ['module1' => Module1::class],
            ],
        ]);

        Yii::$app->set('moduleManager', $oldMM);
    }

    /**
     * @throws Exception
     */
    public function testGetModules(): void
    {
        $moduleManager = Yii::$app->moduleManager;

        $modules = $moduleManager->getModules(['returnClass' => true]);

        static::assertIsArray($modules);
        static::assertCount(static::$moduleDirCount, $modules);
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function testEnableModules(): void
    {
        $this->moduleManager->on(ModuleManager::EVENT_AFTER_MODULE_ENABLE, $this->handleEvent(...));

        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        $module = $this->registerModule($basePath, $config);

        $oldMM = Yii::$app->moduleManager;
        Yii::$app->set('moduleManager', $this->moduleManager);

        static::logInitialize();

        $module->enable();
        $this->moduleManager->getModule($this->moduleManager->register(static::$testModuleRoot . '/module2'))->enable();

        Yii::$app->set('moduleManager', $oldMM);

        static::assertNotLog(
            'Module has not been enabled due to beforeEnable() returning false',
            Logger::LEVEL_WARNING,
            [$module->id],
        );
        static::assertLog(
            'Module has no migrations directory.',
            Logger::LEVEL_TRACE,
            [$module->id],
        );

        static::assertNotLog(
            'Module has not been enabled due to beforeEnable() returning false',
            Logger::LEVEL_WARNING,
            ['module2'],
        );
        static::assertLogRegex(
            '@No new migrations found\. Your system is up-to-date\.@',
            Logger::LEVEL_INFO,
            ['module2'],
        );

        static::logReset();

        /** @noinspection MissedFieldInspection */
        $this->assertEvents([
            [
                'class' => ModuleEvent::class,
                'event' => 'afterModuleEnabled',
                'sender' => $this->moduleManager,
                'data' => null,
                'handled' => false,
                'module' => ['module1' => Module1::class],
            ],
            [
                'class' => ModuleEvent::class,
                'event' => 'afterModuleEnabled',
                'sender' => $this->moduleManager,
                'data' => null,
                'handled' => false,
                'module' => ['module2' => Module2::class],
            ],
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Could not find/load requested module: invalid module id');

        $this->moduleManager->getModule(static::$testModuleRoot . '/non-existing-module');
    }

    /**
     * @noinspection MissedFieldInspection
     */
    public function testEnableModulesWithMigration(): void
    {
        Yii::$app->set('moduleManager', $this->moduleManager);
        $this->moduleManager->on(ModuleManager::EVENT_AFTER_MODULE_ENABLE, $this->handleEvent(...));

        /** @var ModuleWithMigration $module */
        $module = $this->moduleManager->getModule($this->moduleManager->register(static::$testModuleRoot . '/moduleWithMigration'));

        static::logInitialize();

        // ToDo: beforeEnable() has been removed from this PR and will be re-introduced as an event in a follow-up PR
        //        $module->doEnable = false;
        //        static::assertNull($module->enable());
        //        static::assertNull($module->migrationResult);
        //        static::assertNull($module->migrationOutput);
        //        $this->assertEvents();
        //        static::assertLog('Module has not been enabled due to beforeEnable() returning false', Logger::LEVEL_WARNING, [$module->id]);
        //        static::logFlush();

        $module->doEnable = true;
        static::assertTrue($module->enable());
        //        static::assertEquals(ExitCode::OK, $module->migrationResult);
        //        static::assertNotLog('Module has not been enabled due to beforeEnable() returning false', Logger::LEVEL_WARNING, [$module->id]);
        //        static::assertLogRegex('@\*\*\* applied m230911_000100_create_test_table \(time: \d+\.\d+s\)@', Logger::LEVEL_INFO, [$module->id]);
        static::logFlush();

        $this->assertEvents([
            [
                'class' => ModuleEvent::class,
                'event' => 'afterModuleEnabled',
                'sender' => $this->moduleManager,
                'data' => null,
                'handled' => false,
                'module' => ['moduleWithMigration' => ModuleWithMigration::class],
            ],
        ]);

        //        $module->doDisable = false;
        //        static::assertNull($module->disable());
        //        static::assertNull($module->migrationResult);
        //        static::assertNull($module->migrationOutput);
        //        $this->assertEvents();
        //
        //        static::assertLog('Module has not been disabled due to beforeDisable() returning false', Logger::LEVEL_WARNING, [$module->id]);
        //        static::logFlush();

        $module->doDisable = true;
        static::assertTrue($module->disable());
        //        static::assertEquals(ExitCode::OK, $module->migrationResult);
        //        static::assertNotLog('Module has not been enabled due to beforeEnable() returning false', Logger::LEVEL_WARNING, [$module->id]);
        //        static::assertLogRegex('@    > drop table test_module_with_migration \.\.\. done \(time: \d+\.\d+s\)@', Logger::LEVEL_INFO, [$module->id]);
        static::logFlush();
    }

    /**
     * @noinspection MissedFieldInspection
     */
    public function testEnableModulesWithRequirements(): void
    {
        Yii::$app->set('moduleManager', $this->moduleManager);

        $moduleWithRequirements = $this->moduleManager->getModule($this->moduleManager->register(static::$testModuleRoot . '/moduleWithRequirements'));
        $module1 = $this->moduleManager->getModule($this->moduleManager->register(static::$testModuleRoot . '/module1'));

        $this->expectException(ServerErrorHttpException::class);
        $this->expectExceptionMessage('This module cannot work without enabled module "module1"');
        static::assertFalse($moduleWithRequirements->enable());

        static::assertTrue($module1->enable());
        static::assertTrue($moduleWithRequirements->enable());
    }

    /**
     * @throws InvalidConfigException
     */
    public function testFilterModules(): void
    {
        Yii::$app->set('moduleManager', $this->moduleManager);

        $this->moduleManager->getModule($this->moduleManager->register(static::$testModuleRoot . '/module1'))->enable();
        $this->moduleManager->getModule($this->moduleManager->register(static::$testModuleRoot . '/module2'))->enable();

        static::assertEquals(
            ['module1' => Module1::class, 'module2' => Module2::class],
            $this->moduleManager->myModules(),
        );
        static::assertEquals(
            [],
            $this->moduleManager->myCoreModules(),
        );
        static::assertEquals(
            [...static::$moduleEnabledList, 'module1', 'module2'],
            $this->moduleManager->myEnabledModules(),
        );

        $module1 = $this->moduleManager->getModule('module1');
        $module2 = $this->moduleManager->getModule('module2');

        static::assertEquals([], $this->moduleManager->filterModulesByKeyword(null, 'foo'));

        // match keyword
        static::assertEquals(
            ['module1' => $module1],
            $this->moduleManager->filterModulesByKeyword(null, 'one'),
        );
        static::assertEquals(
            ['module2' => $module2],
            $this->moduleManager->filterModulesByKeyword(null, 'two'),
        );
        static::assertEquals(
            ['module1' => $module1, 'module2' => $module2],
            $this->moduleManager->filterModulesByKeyword(null, 'cool'),
        );

        // match name
        static::assertEquals(
            ['module1' => $module1],
            $this->moduleManager->filterModulesByKeyword(null, 'Module 1'),
        );
        static::assertEquals(
            ['module2' => $module2],
            $this->moduleManager->filterModulesByKeyword(null, 'Module 2'),
        );
        static::assertEquals(
            ['module1' => $module1, 'module2' => $module2],
            $this->moduleManager->filterModulesByKeyword(null, 'Example'),
        );

        // match description
        static::assertEquals(
            ['module1' => $module1],
            $this->moduleManager->filterModulesByKeyword(null, 'module 1.'),
        );
        static::assertEquals(
            ['module2' => $module2],
            $this->moduleManager->filterModulesByKeyword(null, 'module 2.'),
        );
        static::assertEquals(
            ['module1' => $module1, 'module2' => $module2],
            $this->moduleManager->filterModulesByKeyword(null, 'testing'),
        );

        $this->moduleManager->on(ModuleManager::EVENT_AFTER_FILTER_MODULES, $this->handleEvent(...));

        static::assertEquals(
            ['module1' => $module1, 'module2' => $module2],
            $this->moduleManager->filterModules(null, ['foo']),
        );

        /** @noinspection MissedFieldInspection */
        $this->assertEvents([
            [
                'class' => ModulesEvent::class,
                'event' => 'afterFilterModules',
                'sender' => $this->moduleManager,
                'data' => null,
                'handled' => false,
                'modules' => ['module1' => 'My Example Module 1', 'module2' => 'My Example Module 2'],
            ],
        ]);

        static::assertEquals([], $this->moduleManager->filterModules(null, ['keyword' => 'foo']));

        /** @noinspection MissedFieldInspection */
        $this->assertEvents([
            [
                'class' => ModulesEvent::class,
                'event' => 'afterFilterModules',
                'sender' => $this->moduleManager,
                'data' => null,
                'handled' => false,
                'modules' => [],
            ],
        ]);

        static::assertEquals(
            ['module2' => $module2],
            $this->moduleManager->filterModules(null, ['keyword' => 'Example Module 2']),
        );

        /** @noinspection MissedFieldInspection */
        $this->assertEvents([
            [
                'class' => ModulesEvent::class,
                'event' => 'afterFilterModules',
                'sender' => $this->moduleManager,
                'data' => null,
                'handled' => false,
                'modules' => ['module2' => 'My Example Module 2'],
            ],
        ]);

        $this->expectException(InvalidArgumentTypeException::class);
        $this->expectExceptionMessage(
            'Argument $filters passed to humhub\components\ModuleManager::filterModules must be one of the following types: array, ArrayAccess - string given.',
        );
        static::assertEquals([], $this->moduleManager->filterModules(null, 'foo'));
    }

    /**
     * @throws InvalidConfigException
     */
    public function testFlushCache(): void
    {
        $oldCache = Yii::$app->cache;

        Yii::$app->set('cache', new ArrayCache());
        static::assertInstanceOf(ArrayCache::class, $cache = Yii::$app->cache);

        static::assertFalse($cache->get(ModuleDiscoveryService::CACHE_ID));
        Yii::$app->cache->set(ModuleDiscoveryService::CACHE_ID, ['foo' => 'bar']);
        static::assertEquals(['foo' => 'bar'], $cache->get(ModuleDiscoveryService::CACHE_ID));

        $this->moduleManager->flushCache();

        static::assertFalse($cache->get(ModuleDiscoveryService::CACHE_ID));

        Yii::$app->set('cache', $oldCache);
    }

    public function getModuleConfig(string $basePath): array
    {
        $this->config = require "$basePath/config.php";
        $this->moduleId = $this->config['id'];
        $this->moduleNS = str_replace('\\', '/', $this->config['namespace'] ?? '');
        $this->moduleClass = $this->config['class'];

        return [
            $basePath,
            $this->config,
        ];
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function registerModule(string $basePath, $config, ?bool $isEnabled = null)
    {
        $isEnabled ??= in_array($this->moduleId, $this->moduleManager->myEnabledModules(), true);
        $isCore = $this->config['isCoreModule'] ?? false;
        $urlManager = null;
        $rules = [];

        if ($isEnabled) {
            // check url-manager
            if (isset($this->config['urlManagerRules'])) {
                $urlManager = Yii::$app->urlManager;
                $rules = $urlManager->rules;
            }

            // check module on app
            if (!is_array($moduleConfig = Yii::$app->modules[$this->moduleId] ?? null)) {
                $moduleConfig = [
                    'class' => $this->moduleClass,
                    'modules' => $this->config['modules'] ?? [],
                ];
            }
        }

        if ($this->moduleNS) {
            static::assertFalse(Yii::getAlias("@$this->moduleNS", false));
        }

        static::assertFalse(Yii::getAlias("@$this->moduleId", false));

        $this->moduleManager->register($basePath, $config);

        static::assertEquals(
            [$this->moduleId => $this->moduleClass],
            $this->moduleManager->myModules(),
            __FUNCTION__ . '.' . 'myModules()',
        );

        static::assertEquals(
            $isCore ? [$this->moduleClass] : [],
            $this->moduleManager->myCoreModules(),
            __FUNCTION__ . '.' . 'myCoreModules()',
        );

        $expected = static::$moduleEnabledList;
        if ($isEnabled && !$isCore) {
            $expected[] = $this->moduleId;
        }
        static::assertEquals(
            $expected,
            $this->moduleManager->myEnabledModules(),
            __FUNCTION__ . '.' . 'myEnabledModules()',
        );

        static::assertTrue($this->moduleManager->hasModule($this->moduleId));

        if ($isEnabled) {
            // check module on app
            static::assertEquals($moduleConfig, Yii::$app->getModules()[$this->moduleId]);
            static::assertInstanceOf($this->moduleClass, Yii::$app->getModule($this->moduleId));
        } else {
            static::assertNull(Yii::$app->getModule($this->moduleId, false));
            static::assertNull(Yii::$app->getModule($this->moduleId, true));
        }

        static::assertInstanceOf($this->moduleClass, $module = $this->moduleManager->getModule($this->moduleId));
        //        $module->setBasePath($basePath);

        static::assertEquals($isCore, $this->moduleManager->isCoreModule($this->moduleId));

        // check if alias has been set
        if ($this->moduleNS) {
            static::assertEquals("$basePath", Yii::getAlias("@$this->moduleNS"));
        }

        // check if alias has been set
        static::assertEquals("$basePath", Yii::getAlias("@$this->moduleId"));

        static::assertEquals([$this->moduleId => $this->moduleClass], $this->moduleManager->getModules([
            'includeCoreModules' => true,
            'enabled' => false,
            'returnClass' => true,
        ]));

        if ($config === null) {
            return $module;
        }

        // check url-manager
        if ($isEnabled && isset($this->config['urlManagerRules'])) {
            static::assertEquals($rules, $urlManager->rules);
        }

        foreach ($this->config['events'] ?? [] as $event) {
            $eventClass = $event['class'] ?? $event[0] ?? null;
            $eventName = $event['event'] ?? $event[1] ?? null;
            $eventHandler = $event['callback'] ?? $event[2] ?? null;

            if (
                $isEnabled && $eventClass && $eventName && is_array($eventHandler) && method_exists(
                    $eventHandler[0],
                    $eventHandler[1],
                )
            ) {
                static::assertTrue(Event::off($eventClass, $eventName, $eventHandler));
            } else {
                static::assertFalse(Event::off($eventClass, $eventName, $eventHandler));
            }
        }

        return $module;
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function registerModuleAsEnabled(string $basePath, $config)
    {
        // set module as enabled
        $this->moduleManager->myEnabledModules()[] = $this->moduleId;

        $module = $this->registerModule($basePath, $config);

        static::assertEquals([$this->moduleId => $this->moduleClass], $this->moduleManager->getModules([
            'includeCoreModules' => true,
            'enabled' => true,
            'returnClass' => true,
        ]));

        return $module;
    }

    public function handleEvent(Event $event, array $eventData = []): void
    {
        $e = [];

        if ($event instanceof ModuleEvent) {
            $e['module'] = [$event->moduleId => $event->module::class];
        }

        if ($event instanceof ModulesEvent) {
            $e['modules'] = array_column($event->modules, 'name', 'id');
        }

        parent::handleEvent($event, $e);
    }

    public function runEventExceptionTest($events, ?string $exceptionMessage): void
    {
        $this->moduleManager = new ModuleManagerMock();

        [$basePath, $config] = $this->getModuleConfig(static::$testModuleRoot . '/module1');

        // set module as enabled
        $this->moduleManager->myEnabledModules()[] = $this->moduleId;

        unset($config['namespace']);

        $config['strict'] = true;
        $config['events'] = $events;

        if ($exceptionMessage !== null) {
            $this->expectException(InvalidConfigException::class);
            $this->expectExceptionMessage($exceptionMessage);
        }

        $this->moduleManager->register($basePath, $config);
    }

    /**
     * @throws Exception
     */
    public function assertModuleActive(): void
    {
        static::assertInstanceOf($this->moduleClass, $this->moduleManager->getModules([
            'includeCoreModules' => true,
            'enabled' => true,
            'returnClass' => false,
        ])[$this->moduleId]);
    }

    /**
     * @throws Exception
     */
    public function assertModuleNotActive(): void
    {
        static::assertEquals([], $this->moduleManager->getModules([
            'includeCoreModules' => true,
            'enabled' => true,
            'returnClass' => false,
        ]));
    }

    public function reset(): void
    {
        if ($this->moduleManager instanceof ModuleManagerMock) {
            foreach ($this->moduleManager->myEnabledModules() as $enableModule) {
                Yii::$app->setModule($enableModule, null);
            }
        }

        Yii::$aliases = static::$aliases;

        $this->firedEvents = [];

        ModuleEnabled::deleteAll([
            'module_id' => [
                'module1',
                'module2',
                'moduleWithMigration',
                'moduleWithRequirements',
                'coreModule',
                'installerModule',
                'invalidModule1',
                'invalidModule2',
            ],
        ]);

        if (Yii::$app->installationState->hasState(InstallationState::STATE_DATABASE_CREATED)) {
            static::$moduleEnabledList ??= ModuleEnabled::find()->select('module_id')->column();
        } else {
            static::$moduleEnabledList ??= [];
        }

        $this->moduleManager = new ModuleManagerMock();
    }

    public function skipIfMarketplaceNotEnabled(): void
    {
        $marketplaceModule = Yii::$app->getModule('marketplace');

        if ($marketplaceModule === null) {
            $this->markTestSkipped();
        }

        Yii::setAlias($marketplaceModule->modulesPath, static::$testModuleRoot);
    }

    /**
     * @return bool|string
     * @throws Exception
     */
    public function createTempDir()
    {
        $tmp = tempnam(sys_get_temp_dir(), 'humhub_' . time() . '_');
        unlink($tmp);
        FileHelper::createDirectory($tmp);

        static::assertDirectoryExists($tmp);

        return $tmp;
    }
}
