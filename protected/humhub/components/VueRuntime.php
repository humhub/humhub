<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components;

use humhub\assets\CoreVueAsset;
use humhub\assets\VueAsset;
use yii\web\AssetBundle;
use humhub\helpers\Html;
use Yii;
use yii\helpers\Json;

/**
 * Where the Vue runtime and the Vue bundles are: the import map of a page, and the JS config with which the runtime
 * loads the bundle of a module when one of its components is used first. Read from the manifests the build writes
 * next to the bundles (`resources/js/humhub.<id>.vue.json`).
 *
 * @see docs/develop/ui-js-vuejs-components.md#loading-and-bundling
 * @since 1.20
 */
class VueRuntime
{
    /**
     * The import map of a page: the bare imports of the Vue code, `vue` and `@humhub/vue`.
     */
    public static function renderImportMap(): string
    {
        $assetManager = Yii::$app->assetManager;

        return Html::script(Json::htmlEncode([
            'imports' => [
                'vue' => $assetManager->getBundle(VueAsset::class)->baseUrl . '/' . VueAsset::moduleFile() . '?v=' . VueAsset::version(),
                '@humhub/vue' => self::entryUrl($assetManager->getBundle(CoreVueAsset::class), CoreVueAsset::RUNTIME),
            ],
        ]), ['type' => 'importmap']);
    }

    /**
     * The notice in a browser without import maps, where the runtime cannot start: a classic inline script that checks
     * `HTMLScriptElement.supports('importmap')` (`resources/js/humhub.browser-check.js`).
     */
    public static function renderBrowserCheck(): string
    {
        $script = file_get_contents(Yii::getAlias('@humhub/resources/js/humhub.browser-check.js'));
        $message = Yii::t('base', 'Your browser is outdated, so parts of this site do not work. Please update it or use another browser.');

        return Html::script(trim($script) . '(' . Json::htmlEncode($message) . ');');
    }

    /**
     * The JS config of the `vue` module: which module provides a component (`components`), which modules override one
     * (`overrides`, the one whose override applies first), which module registers a filter type, picker source or
     * picker image (`registrations`: kind -> key -> module) and the URL of each module's bundle (`modules`). The core
     * components are not listed: they are in the runtime.
     *
     * Of two modules providing the same component or registration, the one whose id sorts first provides it. Of
     * several overrides of a component, a theme's applies before a module's, and among those the one whose id sorts
     * first.
     *
     * @return array{components: array<string, string>, overrides: array<string, string[]>, registrations: array<string, array<string, string>>, modules: array<string, string>}
     */
    public static function getJsConfig(): array
    {
        return self::getBundles();
    }

    /**
     * Preloads the bundle of the module of a component (`<link rel="modulepreload">`), so that an island on the page,
     * e.g. a [[\humhub\widgets\VueComponent]], mounts without waiting for it.
     */
    public static function preload(View $view, string $name): void
    {
        $bundles = self::getBundles();
        $url = $bundles['modules'][$bundles['components'][$name] ?? ''] ?? null;

        if ($url !== null) {
            $view->registerLinkTag(['rel' => 'modulepreload', 'href' => $url], 'modulepreload-' . $url);
        }
    }

    /**
     * Read once per request (`runtimeCache`).
     *
     * @return array{components: array<string, string>, overrides: array<string, string[]>, registrations: array<string, array<string, string>>, modules: array<string, string>}
     */
    private static function getBundles(): array
    {
        return Yii::$app->runtimeCache->getOrSet(self::class, function (): array {
            $bundles = ['components' => [], 'overrides' => [], 'registrations' => [], 'modules' => []];
            $overrides = ['theme' => [], 'module' => []];

            // Sorted: the order in which modules win does not depend on the order they were enabled in
            $moduleIds = array_keys(Yii::$app->moduleManager->getEnabledModules(['includeCoreModules' => true, 'returnClass' => true]));
            sort($moduleIds);
            foreach ($moduleIds as $moduleId) {
                // Published as its VueAssetBundle publishes it: the same URL
                $sourcePath = self::sourcePath($moduleId);
                $file = self::bundleFile($moduleId);
                $manifest = self::readManifest($sourcePath, $file);
                if ($manifest === null) {
                    continue;
                }

                $baseUrl = Yii::$app->assetManager->publish($sourcePath)[1];
                $bundles['modules'][$moduleId] = $baseUrl . '/' . $file . '?v=' . $manifest['version'];
                foreach ($manifest['components'] as $name) {
                    $bundles['components'][$name] ??= $moduleId;
                }
                foreach ($manifest['overrides'] ?? [] as $name) {
                    $overrides[empty($manifest['theme']) ? 'module' : 'theme'][$name][] = $moduleId;
                }
                foreach ($manifest['registrations'] ?? [] as $kind => $keys) {
                    foreach ((array)$keys as $key) {
                        $bundles['registrations'][$kind][$key] ??= $moduleId;
                    }
                }
            }

            foreach (array_keys($overrides['theme'] + $overrides['module']) as $name) {
                $bundles['overrides'][$name] = array_merge($overrides['theme'][$name] ?? [], $overrides['module'][$name] ?? []);
            }

            return $bundles;
        });
    }

    /**
     * The directory a module's Vue bundle is published from, its `resources/`: the same for its
     * [[\humhub\components\assets\VueAssetBundle]] and for the runtime's loader.
     */
    public static function sourcePath(string $moduleId): string
    {
        return '@' . $moduleId . '/resources';
    }

    /**
     * The Vue bundle of a module, relative to its resources directory.
     */
    public static function bundleFile(string $moduleId): string
    {
        return 'js/humhub.' . $moduleId . '.vue.js';
    }

    /**
     * The URL of a Vue bundle (`js/humhub.<id>.vue.js`) with the version of its build: an ES module is one module per
     * URL, so the script tag, the import map and the runtime's loader name it alike.
     */
    public static function entryUrl(AssetBundle $bundle, string $file): string
    {
        $manifest = self::readManifest($bundle->sourcePath, $file);

        return $bundle->baseUrl . '/' . $file . ($manifest !== null ? '?v=' . $manifest['version'] : '');
    }

    /**
     * A fingerprint of the Vue bundles in a resources directory (its `js/*.vue.js` files), or an empty string when
     * it has none. The asset manager publishes the directory under a name that depends on it: the URL of a bundle
     * carries the version of its build, so the file served there has to be the file of the source directory, and
     * never the copy of an older build that was published before an update.
     *
     * Taken from the bytes of the bundles, not from their manifests: an update may replace the two files one after
     * the other.
     *
     * @since 1.20
     */
    public static function bundleFingerprint(string $directory): string
    {
        $directory = rtrim($directory, '/\\') . '/js';

        return Yii::$app->runtimeCache->getOrSet([self::class, 'fingerprint', $directory], function () use ($directory): string {
            $hashes = [];
            // Not glob(): the path of an installation may contain its pattern characters
            foreach (is_dir($directory) ? scandir($directory) : [] as $file) {
                if (str_ends_with($file, '.vue.js') && ($hash = @hash_file('xxh3', $directory . '/' . $file)) !== false) {
                    $hashes[] = $file . ':' . $hash;
                }
            }

            return $hashes === [] ? '' : hash('xxh32', implode('|', $hashes));
        });
    }

    /**
     * The manifest the build wrote next to a bundle (`js/humhub.<id>.vue.json` for `js/humhub.<id>.vue.js`), or
     * `null`.
     */
    public static function readManifest(string $sourcePath, string $file): ?array
    {
        $path = Yii::getAlias($sourcePath . '/' . preg_replace('/\.js$/', '.json', $file), false);

        return Yii::$app->runtimeCache->getOrSet([self::class, $path], function () use ($path) {
            $manifest = ($path !== false && is_file($path)) ? Json::decode(file_get_contents($path)) : null;

            return isset($manifest['version'], $manifest['components']) ? $manifest : null;
        });
    }
}
