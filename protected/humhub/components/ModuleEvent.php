<?php

namespace humhub\components;

use Yii;

class ModuleEvent extends \yii\base\Event
{
    /**
     * @var string id of the affected module
     */
    public $moduleId;

    /**
     * @var Module
     */
    public $module;

    public function init(): void
    {
        parent::init();
        if ($this->module) {
            $this->moduleId = $this->module->id;
        }
    }

    /**
     * @return Module|null the module instance if already installed
     * @throws \yii\base\Exception
     * @throws \yii\base\InvalidConfigException
     */
    public function getModule()
    {
        if (!$this->module && $this->moduleId) {
            $this->module = Yii::$app->moduleManager->getModule($this->moduleId);
        }

        return $this->module;
    }
}
