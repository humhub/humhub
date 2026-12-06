<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components\assets;

use humhub\components\VueRuntime;
use Yii;
use yii\base\InvalidConfigException;
use yii\web\View;

/**
 * The Vue bundle of a module (`resources/js/vue/humhub.<id>.vue.js`), an ES module.
 *
 * A subclass in the module's namespace declares nothing: register it where the module's registrations are needed up
 * front, e.g. its slot entries (see [[\humhub\components\VueExtensions]]). Its components load on first use without
 * it, and a component of another module it nests loads that module's bundle by itself.
 *
 * @see docs/develop/ui-js-vuejs-components.md#loading-and-bundling
 * @since 1.20
 */
abstract class VueAssetBundle extends AssetBundle
{
    /**
     * @inheritdoc
     */
    public $defer = false;

    /**
     * @inheritdoc
     */
    public $jsPosition = View::POS_HEAD;

    /**
     * @inheritdoc
     */
    public $jsOptions = ['type' => 'module'];

    /**
     * @inheritdoc
     */
    public function init()
    {
        if ($this->sourcePath === null || $this->js === []) {
            $moduleId = Yii::$app->moduleManager->getModuleIdByClass(static::class);

            if ($moduleId === null) {
                throw new InvalidConfigException(
                    static::class . ' belongs to no registered module: a Vue asset bundle has to live in its module\'s namespace.',
                );
            }

            $this->sourcePath ??= '@' . $moduleId . '/resources';

            if ($this->js === []) {
                $this->js = ['js/vue/humhub.' . $moduleId . '.vue.js'];
            }
        }

        parent::init();
    }

    /**
     * @inheritdoc
     *
     * With the version of the build instead of the timestamp: the import map and the runtime's loader name the file
     * alike (see [[VueRuntime::entryUrl()]]).
     */
    public function registerAssetFiles($view)
    {
        foreach ($this->js as $js) {
            $view->registerJsFile(VueRuntime::entryUrl($this, $js), ['appendTimestamp' => false] + $this->jsOptions);
        }
    }
}
