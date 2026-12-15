<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\assets;

use humhub\components\assets\AssetBundle;
use Yii;

/**
 * Vue 3, the runtime-only ES module build: the CSP forbids the template compiler (see docs/develop/ui-js-vuejs.md).
 *
 * Registers no script: the import map of the page points `vue` to it (see [[\humhub\components\VueRuntime]]).
 *
 * @since 1.20
 */
class VueAsset extends AssetBundle
{
    /**
     * @inheritdoc
     */
    public $sourcePath = '@npm/vue/dist';

    /**
     * @inheritdoc
     */
    public $publishOptions = [
        'only' => [
            'vue.runtime.esm-browser.js',
            'vue.runtime.esm-browser.prod.js',
        ],
    ];

    /**
     * The file `vue` points to: the debug build (warnings, Vue Devtools) in debug mode
     */
    public static function moduleFile(): string
    {
        return static::useProductionAssets() ? 'vue.runtime.esm-browser.prod.js' : 'vue.runtime.esm-browser.js';
    }

    /**
     * The version of Vue, the `?v=` of its URL
     */
    public static function version(): string
    {
        $package = Yii::getAlias('@npm/vue/package.json');

        return is_file($package) ? (string)(json_decode(file_get_contents($package), true)['version'] ?? '') : '';
    }
}
