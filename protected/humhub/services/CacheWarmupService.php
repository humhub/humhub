<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\services;

use humhub\components\Module;
use humhub\components\Theme;
use humhub\helpers\ThemeHelper;
use ReflectionClass;
use Yii;
use yii\helpers\FileHelper;
use yii\web\AssetBundle;

/**
 * Builds in advance what the first page requests after a deployment or a flushed cache
 * would otherwise build on the fly: the CSS of the active theme, the published assets of
 * the core and of the enabled modules, and the database schema cache.
 *
 * Only missing parts are built, nothing is invalidated - that is the job of flushing the
 * caches.
 *
 * @since 1.20
 */
class CacheWarmupService
{
    /**
     * Publishes the resources of the active theme and builds its CSS unless it exists,
     * which is the check {@see Theme::register()} makes on a page request.
     *
     * @return bool|string true if the CSS was built, false if it already existed, or the error
     */
    public function warmTheme(): bool|string
    {
        $theme = Yii::$app->view->theme;

        if (!$theme instanceof Theme) {
            return 'No theme is active.';
        }

        if ($theme->publishResources() === '') {
            return 'The theme directory does not exist: ' . $theme->getBasePath();
        }

        $cssFile = $theme->getPublishedResourcesPath() . '/css/theme.css';
        if (Yii::$app->assetManager->fileLastModified($cssFile) !== null) {
            return false;
        }

        return ThemeHelper::buildCss($theme);
    }

    /**
     * Publishes the `resources` directory of the enabled modules.
     *
     * @return string[] the errors, indexed by module ID
     */
    public function warmModuleResources(): array
    {
        $errors = [];

        foreach ($this->getEnabledModules() as $module) {
            $path = Yii::getAlias($module->getAssetPath());
            if (!is_dir($path)) {
                continue;
            }

            try {
                Yii::$app->assetManager->publish($path);
            } catch (\Throwable $e) {
                $errors[$module->id] = $e->getMessage();
            }
        }

        return $errors;
    }

    /**
     * Publishes the asset bundles of the core and of the enabled modules, together with
     * the bundles they depend on - as registering them on a page would.
     *
     * @return string[] the errors, indexed by asset bundle class, or by module ID if the
     *                  asset bundles of a module cannot be loaded
     */
    public function warmAssetBundles(): array
    {
        $errors = [];
        $done = [];

        foreach ($this->getAssetBundleClasses($errors) as $class) {
            $this->publishAssetBundle($class, $done, $errors);
        }

        return $errors;
    }

    /**
     * Loads the schema of all database tables, so it is cached.
     *
     * @return int the number of tables, 0 if the schema cache is disabled
     */
    public function warmSchemaCache(): int
    {
        $db = Yii::$app->db;

        return $db->enableSchemaCache ? count($db->getSchema()->getTableSchemas()) : 0;
    }

    /**
     * @param string[] $errors receives the errors of the modules whose asset bundles cannot be
     *                         loaded, e.g. one that extends a removed core class, indexed by module ID
     * @return string[] the asset bundle classes of the core (`humhub\assets`) and of the
     *                  enabled modules (their `assets` directory)
     */
    public function getAssetBundleClasses(array &$errors = []): array
    {
        $classes = [];

        foreach (FileHelper::findFiles(Yii::getAlias('@humhub/assets'), ['only' => ['*.php'], 'recursive' => false]) as $file) {
            $classes[] = 'humhub\\assets\\' . basename((string) $file, '.php');
        }

        foreach ($this->getEnabledModules() as $module) {
            try {
                array_push($classes, ...$module->getAssetClasses());
            } catch (\Throwable $e) {
                $errors[$module->id] = $e->getMessage();
            }
        }

        return array_values(array_filter(
            array_unique($classes),
            fn($class): bool => is_subclass_of($class, AssetBundle::class) && !(new ReflectionClass($class))->isAbstract(),
        ));
    }

    /**
     * @param array<string, true> $done the bundles already published
     * @param string[] $errors receives the error of a bundle that cannot be published, indexed by its class
     */
    private function publishAssetBundle(string $class, array &$done, array &$errors): void
    {
        if (isset($done[$class])) {
            return;
        }
        $done[$class] = true;

        try {
            $bundle = Yii::$app->assetManager->getBundle($class);
        } catch (\Throwable $e) {
            $errors[$class] = $e->getMessage();
            return;
        }

        foreach ($bundle->depends as $dependency) {
            $this->publishAssetBundle($dependency, $done, $errors);
        }
    }

    /**
     * @return Module[]
     */
    private function getEnabledModules(): array
    {
        return Yii::$app->moduleManager->getEnabledModules(['includeCoreModules' => true]);
    }
}
