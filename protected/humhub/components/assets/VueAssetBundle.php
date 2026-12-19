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
 * The Vue bundle of a module (`resources/js/humhub.<id>.vue.js`), an ES module.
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
        $moduleId = Yii::$app->moduleManager->getModuleIdByClass(static::class);

        if ($moduleId !== null) {
            // Where VueRuntime loads the bundle from when a component is used by name: another path would be another
            // URL, and the bundle would run twice
            $sourcePath = VueRuntime::sourcePath($moduleId);

            if ($this->sourcePath !== null && rtrim(Yii::getAlias($this->sourcePath), '/\\') !== Yii::getAlias($sourcePath)) {
                throw new InvalidConfigException(
                    static::class . ': the Vue bundle of a module is published from ' . $sourcePath . ', not from ' . $this->sourcePath . '.',
                );
            }

            $this->sourcePath = $sourcePath;

            if ($this->js === []) {
                $this->js = [VueRuntime::bundleFile($moduleId)];
            }
        } elseif ($this->sourcePath === null || $this->js === []) {
            throw new InvalidConfigException(
                static::class . ' belongs to no registered module: a Vue asset bundle has to live in its module\'s namespace.',
            );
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
