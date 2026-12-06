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
 * (`resources/js/vue/manifest.json`).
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
     * The JS config of the `vue` module: which module provides a component (`components`) and the URL of each
     * module's bundle (`modules`). The core components are not listed: they are in the runtime.
     *
     * @return array{components: array<string, string>, modules: array<string, string>}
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
     * @return array{components: array<string, string>, modules: array<string, string>}
     */
    private static function getBundles(): array
    {
        return Yii::$app->runtimeCache->getOrSet(self::class, function () {
            $bundles = ['components' => [], 'modules' => []];

            $moduleIds = array_keys(Yii::$app->moduleManager->getEnabledModules(['includeCoreModules' => true, 'returnClass' => true]));
            foreach ($moduleIds as $moduleId) {
                // Published as its VueAssetBundle publishes it: the same URL
                $sourcePath = '@' . $moduleId . '/resources';
                $manifest = self::readManifest($sourcePath);
                if ($manifest === null) {
                    continue;
                }

                $baseUrl = Yii::$app->assetManager->publish($sourcePath)[1];
                $bundles['modules'][$moduleId] = $baseUrl . '/js/vue/' . $manifest['entry'] . '?v=' . $manifest['version'];
                foreach ($manifest['components'] as $name) {
                    $bundles['components'][$name] ??= $moduleId;
                }
            }

            return $bundles;
        });
    }

    /**
     * The URL of a Vue bundle (`js/vue/humhub.<id>.vue.js`) with the version of its build: an ES module is one module
     * per URL, so the script tag, the import map and the runtime's loader name it alike.
     */
    public static function entryUrl(AssetBundle $bundle, string $file): string
    {
        $manifest = self::readManifest($bundle->sourcePath);

        return $bundle->baseUrl . '/' . $file . ($manifest !== null ? '?v=' . $manifest['version'] : '');
    }

    /**
     * The manifest the build wrote into a resources directory, or `null`.
     */
    public static function readManifest(string $sourcePath): ?array
    {
        $file = Yii::getAlias($sourcePath . '/js/vue/manifest.json', false);

        return Yii::$app->runtimeCache->getOrSet([self::class, $file], function () use ($file) {
            $manifest = ($file !== false && is_file($file)) ? Json::decode(file_get_contents($file)) : null;

            return isset($manifest['version'], $manifest['entry'], $manifest['components']) ? $manifest : null;
        });
    }
}
