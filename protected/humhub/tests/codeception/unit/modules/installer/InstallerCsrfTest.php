<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\modules\installer;

use Codeception\Test\Unit;
use humhub\components\InstallationState;
use humhub\components\SettingsManager;
use humhub\modules\installer\controllers\SetupController;
use Yii;
use yii\base\InlineAction;
use yii\caching\DummyCache;
use yii\db\Connection;

/**
 * @since 1.20
 */
class InstallerCsrfTest extends Unit
{
    public function testInstallerKeepsCsrfValidation(): void
    {
        $originalDb = Yii::$app->get('db');
        $originalCache = Yii::$app->get('cache');
        $originalSettings = Yii::$app->get('settings');
        $originalController = Yii::$app->controller;

        try {
            // A reachable database without a HumHub installation, as during a fresh installation
            Yii::$app->set('cache', ['class' => DummyCache::class]);
            Yii::$app->set('db', [
                'class' => Connection::class,
                'dsn' => preg_replace('/dbname=[^;]*/', 'dbname=information_schema', $originalDb->dsn),
                'username' => $originalDb->username,
                'password' => $originalDb->password,
                'charset' => $originalDb->charset,
            ]);
            Yii::$app->set('settings', ['class' => SettingsManager::class, 'moduleId' => 'base']);
            $this->assertFalse(InstallationState::instance(true)->hasState(InstallationState::STATE_INSTALLED));

            $module = Yii::$app->getModule('installer');
            $controller = new SetupController('setup', $module);
            Yii::$app->controller = $controller;

            $this->assertTrue($module->beforeAction(new InlineAction('database', $controller, 'actionDatabase')));
            $this->assertTrue($controller->enableCsrfValidation);
        } finally {
            Yii::$app->controller = $originalController;
            Yii::$app->set('db', $originalDb);
            Yii::$app->set('cache', $originalCache);
            Yii::$app->set('settings', $originalSettings);
            InstallationState::instance(true);
        }
    }
}
