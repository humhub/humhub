<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\modules\installer;

use Codeception\Test\Unit;
use humhub\helpers\ConfigHelper;
use humhub\modules\installer\controllers\SetupController;
use humhub\modules\installer\forms\DatabaseForm;
use Yii;

/**
 * @since 1.19.6
 */
class DatabaseFormTest extends Unit
{
    private array $common = [];
    private array $env = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->common = ConfigHelper::instance()->getCommon();
        $this->env = ConfigHelper::instance()->getEnv();
        ConfigHelper::instance()->setCommon([]);
    }

    protected function tearDown(): void
    {
        ConfigHelper::instance()->setCommon(...$this->common)->setEnv(...$this->env);

        parent::tearDown();
    }

    /**
     * @param array<string, string> $dbConfig
     */
    private function setDbConfig(array $dbConfig): void
    {
        ConfigHelper::instance()->setEnv(['components' => ['db' => $dbConfig]]);
    }

    public function testFixedAttributesAreNotChangedByTheRequest(): void
    {
        $this->setDbConfig([
            'dsn' => 'mysql:host=db.example.org;dbname=humhub_fixed',
            'username' => 'fixed_user',
            'password' => 'fixed_secret',
        ]);

        $form = new DatabaseForm();
        $form->autoLoad();

        foreach (['hostname', 'port', 'username', 'password', 'database'] as $attribute) {
            $this->assertTrue($form->isFixed($attribute), $attribute);
        }

        $this->assertTrue($form->load(['DatabaseForm' => [
            'hostname' => 'attacker.example.org',
            'port' => '3307',
            'username' => 'other_user',
            'password' => SetupController::PASSWORD_PLACEHOLDER,
            'database' => 'other_db',
            'create' => '0',
        ]]));

        $this->assertSame('db.example.org', $form->hostname);
        $this->assertSame('', (string)$form->port);
        $this->assertSame('fixed_user', $form->username);
        $this->assertSame('fixed_secret', $form->password);
        $this->assertSame('humhub_fixed', $form->database);
        $this->assertSame('0', $form->create);
        $this->assertTrue($form->validate());
        $this->assertSame('mysql:host=db.example.org;dbname=humhub_fixed', $form->getDbConfigAsArray()['dsn']);
    }

    public function testFixedPortIsKept(): void
    {
        $this->setDbConfig(['dsn' => 'mysql:host=db.example.org;port=3310;dbname=humhub_fixed']);

        $form = new DatabaseForm();
        $form->autoLoad();
        $form->load(['DatabaseForm' => ['port' => '3307', 'username' => 'user', 'password' => 'secret']]);

        $this->assertSame('3310', (string)$form->port);
        $this->assertTrue($form->validate());
    }

    public function testFixedPasswordIsNotUsedWithAHostFromTheRequest(): void
    {
        $this->setDbConfig(['username' => 'fixed_user', 'password' => 'fixed_secret']);

        $form = new DatabaseForm();
        $form->autoLoad();
        $form->load(['DatabaseForm' => ['hostname' => 'attacker.example.org', 'database' => 'humhub']]);

        $this->assertSame('fixed_secret', $form->password);
        $this->assertFalse($form->validate());
        $this->assertTrue($form->hasErrors('hostname'));
    }

    public function testDatabaseNameIsValidated(): void
    {
        $this->setDbConfig(['dsn' => 'mysql:host=db.example.org', 'username' => 'fixed_user', 'password' => 'fixed_secret']);

        foreach (['humhub;host=attacker.example.org', 'humhub" OR 1', 'humhub`', 'hum hub'] as $database) {
            $form = new DatabaseForm();
            $form->autoLoad();
            $form->load(['DatabaseForm' => ['database' => $database]]);

            $this->assertFalse($form->validate(), $database);
            $this->assertTrue($form->hasErrors('database'), $database);
        }

        foreach (['humhub', 'humhub_prod', 'humhub-2', 'hümhub$1'] as $database) {
            $form = new DatabaseForm();
            $form->autoLoad();
            $form->load(['DatabaseForm' => ['database' => $database]]);

            $this->assertTrue($form->validate(), $database);
        }
    }

    public function testFixedDatabaseNameIsNotValidated(): void
    {
        $this->setDbConfig(['dsn' => 'mysql:host=db.example.org;dbname=humhub db', 'username' => 'u', 'password' => 'p']);

        $form = new DatabaseForm();
        $form->autoLoad();

        $this->assertTrue($form->validate());
    }

    public function testAllAttributesAreSafeWithoutFixedConfiguration(): void
    {
        $form = new DatabaseForm();
        $form->autoLoad();

        $this->assertTrue($form->load(['DatabaseForm' => [
            'hostname' => 'localhost',
            'port' => '3307',
            'username' => 'user',
            'password' => 'secret',
            'database' => 'humhub',
            'create' => '1',
        ]]));

        $this->assertSame('localhost', $form->hostname);
        $this->assertSame('3307', $form->port);
        $this->assertSame('user', $form->username);
        $this->assertSame('secret', $form->password);
        $this->assertSame('humhub', $form->database);
        $this->assertTrue($form->validate());
    }

    public function testFixedPasswordIsNotRendered(): void
    {
        $this->setDbConfig([
            'dsn' => 'mysql:host=db.example.org;dbname=humhub_fixed',
            'username' => 'fixed_user',
            'password' => 'fixed_secret_7f3a',
        ]);

        $output = $this->renderDatabaseStep();

        $this->assertStringNotContainsString('fixed_secret_7f3a', $output);
        $this->assertStringContainsString(SetupController::PASSWORD_PLACEHOLDER, $output);
        $this->assertStringContainsString('db.example.org', $output);
    }

    private function renderDatabaseStep(): string
    {
        $controller = new SetupController('setup', Yii::$app->getModule('installer'));
        $controller->layout = false;
        $originalController = Yii::$app->controller;
        $originalBundles = Yii::$app->assetManager->bundles;
        Yii::$app->controller = $controller;
        Yii::$app->request->setUrl('/installer/setup/database');
        // Asset bundles are not of interest here, do not publish them
        Yii::$app->assetManager->bundles = false;

        try {
            return $controller->actionDatabase();
        } finally {
            Yii::$app->controller = $originalController;
            Yii::$app->request->setUrl(null);
            Yii::$app->assetManager->bundles = $originalBundles;
        }
    }
}
