<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\_support;

use Codeception\Configuration;
use humhub\models\ModuleEnabled;
use Yii;
use yii\base\Event;

/**
 * Gives a suite exactly the modules its configuration lists (`modules` in `tests/config/test.php`).
 *
 * The test database is shared by all suites: a module enabled by one suite stayed enabled for the
 * next ones and its event handlers ran in their tests. Every non-core module that is not listed is
 * therefore disabled.
 *
 * Disabling only deregisters the module ({@see \humhub\services\ModuleService::disable()}): its
 * tables and data stay, no uninstall migration runs, so enabling it again in a later suite is cheap.
 *
 * In the process that booted with the module still enabled, only the module's state and the event
 * handlers of its config.php are undone: handlers attached in its init() or bootstrap, or as
 * closures, its URL rules and configuration merged at boot stay until the next application.
 *
 * The list is the suite's `humhub_modules`, which `Configuration::append()` merges across the
 * configurations a run includes: "exact" holds per suite process.
 *
 * @since 1.20
 */
class SuiteModules
{
    public static function apply(?string $caller = null): void
    {
        codecept_debug(sprintf('[%s] Initializing Modules', $caller ?? __METHOD__));

        static::enableOnly(Configuration::config()['humhub_modules'] ?? []);
    }

    /**
     * Enables the given modules and disables every other enabled non-core module.
     *
     * @param string[] $moduleIds
     */
    public static function enableOnly(array $moduleIds): void
    {
        static::disableOthers($moduleIds);

        foreach ($moduleIds as $moduleId) {
            Yii::$app->moduleManager->getModule($moduleId)->enable();
        }
    }

    /**
     * Disables every enabled non-core module which is not in the given list.
     */
    protected static function disableOthers(array $moduleIds): void
    {
        $moduleManager = Yii::$app->moduleManager;
        $enabledIds = ModuleEnabled::find()->select('module_id')->column();

        foreach (array_diff($enabledIds, $moduleIds) as $moduleId) {
            if (!$moduleManager->hasModule($moduleId)) {
                // Not available in this installation: only drop the record.
                ModuleEnabled::findOne(['module_id' => $moduleId])?->delete();
                $moduleManager->markAsDisabled($moduleId);
                continue;
            }

            if ($moduleManager->isCoreModule($moduleId)) {
                continue;
            }

            $module = $moduleManager->getModule($moduleId);
            $module->getModuleService()->disable();
            // The application of the running test was bootstrapped while the module was enabled.
            static::detachEventHandlers($module->getBasePath());
            codecept_debug(sprintf('Disabled module %s, it is not listed in the suite configuration', $moduleId));
        }
    }

    /**
     * Detaches the event handlers the module manager registered from the module's config.php.
     */
    protected static function detachEventHandlers(string $basePath): void
    {
        $file = $basePath . '/config.php';
        $config = is_file($file) ? include $file : [];

        foreach ($config['events'] ?? [] as $event) {
            $class = $event['class'] ?? $event[0] ?? null;
            $name = $event['event'] ?? $event[1] ?? null;
            $handler = $event['callback'] ?? $event[2] ?? null;

            if (!is_string($class) || !is_string($name) || !is_array($handler)) {
                continue;
            }

            $class = ltrim($class, '\\');
            Event::off($class, $name, $handler);

            // Also on the parent, where the module manager may have registered a shim's handler.
            if (class_exists($class) && ($parent = get_parent_class($class)) !== false) {
                Event::off($parent, $name, $handler);
            }
        }
    }
}
