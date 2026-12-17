<?php

use humhub\components\Migration;
use humhub\models\ModuleEnabled;

class m260327_092412_module_version extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $this->safeAddColumn('module_enabled', 'version', $this->string(16)->notNull()->defaultValue(''));

        foreach (ModuleEnabled::find()->each() as $moduleEnabled) {
            /** @var ModuleEnabled $moduleEnabled */
            try {
                $version = Yii::$app->getModule($moduleEnabled->module_id)?->version ?? '';
            } catch (\Throwable $e) {
                Yii::warning('Could not determine version of module "' . $moduleEnabled->module_id . '": ' . $e->getMessage(), 'migration');
                $version = '';
            }
            $this->updateSilent('module_enabled', ['version' => $version], ['module_id' => $moduleEnabled->module_id]);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $this->safeDropColumn('module_enabled', 'version');
    }
}
