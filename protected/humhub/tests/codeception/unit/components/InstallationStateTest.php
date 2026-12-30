<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components;

use humhub\components\InstallationState;
use humhub\components\SettingsManager;
use humhub\modules\installer\controllers\SetupController;
use tests\codeception\_support\HumHubDbTestCase;
use Throwable;
use Yii;
use yii\base\InlineAction;
use yii\caching\DummyCache;
use yii\db\Connection;
use yii\web\HttpException;

/**
 * @since 1.19
 */
class InstallationStateTest extends HumHubDbTestCase
{
    /**
     * On a healthy, installed system the state resolves to INSTALLED and the
     * database is never flagged as unreachable.
     */
    public function testHealthyDatabaseIsNotUnreachable(): void
    {
        $state = InstallationState::instance(true);

        $this->assertFalse($state->isDatabaseUnreachable());
        $this->assertNull($state->getDatabaseConnectionError());
        $this->assertTrue($state->hasState(InstallationState::STATE_INSTALLED));
    }

    /**
     * A configured database whose SERVER is unreachable (connection refused) is
     * a real outage: it must NOT fall back to a lower state that presents the
     * installer for an already installed instance.
     */
    public function testUnreachableServerIsAnOutage(): void
    {
        $this->withDatabase(
            fn(Connection $db): array => [
                'class' => Connection::class,
                'dsn' => 'mysql:host=127.0.0.1;port=1;dbname=humhub_unreachable',
                'username' => 'humhub',
                'password' => 'humhub',
            ],
            function (InstallationState $state): void {
                $this->assertTrue($state->isDatabaseUnreachable());
                $this->assertInstanceOf(Throwable::class, $state->getDatabaseConnectionError());
                $this->assertFalse($state->hasState(InstallationState::STATE_INSTALLED));
            },
        );
    }

    /**
     * Server reachable but the database/schema does not exist yet (fresh Docker
     * install, MySQL 1049): not an outage — keep showing the installer, which
     * creates the database.
     */
    public function testMissingDatabaseIsNotUnreachable(): void
    {
        $this->withDatabase(
            fn(Connection $db): array => [
                'class' => Connection::class,
                'dsn' => preg_replace('/dbname=[^;]*/', 'dbname=humhub_missing_db_test', $db->dsn),
                'username' => $db->username,
                'password' => $db->password,
                'charset' => $db->charset,
            ],
            function (InstallationState $state): void {
                $this->assertFalse($state->isDatabaseUnreachable(), 'A missing database is not an outage');
                $this->assertNull($state->getDatabaseConnectionError());
                $this->assertFalse($state->hasState(InstallationState::STATE_INSTALLED));
            },
        );
    }

    /**
     * Server reachable but the credentials are wrong (incomplete config, MySQL
     * 1045/1698): the server responded, so it is not an outage — keep showing
     * the installer rather than returning a 503.
     */
    public function testAuthenticationFailureIsNotUnreachable(): void
    {
        $this->withDatabase(
            fn(Connection $db): array => [
                'class' => Connection::class,
                'dsn' => $db->dsn,
                'username' => $db->username,
                'password' => $db->password . '_wrong_xyz',
                'charset' => $db->charset,
            ],
            function (InstallationState $state): void {
                $this->assertFalse($state->isDatabaseUnreachable(), 'An auth failure is not an outage');
                $this->assertFalse($state->hasState(InstallationState::STATE_INSTALLED));
            },
        );
    }

    /**
     * An incomplete DSN without a database name: the connection opens but no
     * database is selected (MySQL 1046). This must be handled gracefully (no
     * uncaught error) and treated as a not-yet-configured install.
     */
    public function testMissingDatabaseNameIsNotUnreachable(): void
    {
        $this->withDatabase(
            fn(Connection $db): array => [
                'class' => Connection::class,
                'dsn' => preg_replace('/;?dbname=[^;]*/', '', $db->dsn),
                'username' => $db->username,
                'password' => $db->password,
                'charset' => $db->charset,
            ],
            function (InstallationState $state): void {
                $this->assertFalse($state->isDatabaseUnreachable(), 'A missing database name is not an outage');
                $this->assertFalse($state->hasState(InstallationState::STATE_INSTALLED));
            },
        );
    }

    /**
     * The settings manager swallows an error while loading its values. When they could not be loaded (e.g. no
     * free database connection at that moment) but the database answers when the state is determined, the stored
     * state must be read again instead of taking the instance for one that is not installed yet.
     */
    public function testFailedSettingsLoadKeepsInstalledState(): void
    {
        InstallationState::instance()->setInstalled();
        Yii::$app->settings->set('installationStateTestValue', 'stored');

        $originalDb = Yii::$app->get('db');
        $originalCache = Yii::$app->get('cache');
        $originalSettings = Yii::$app->get('settings');

        try {
            Yii::$app->set('cache', ['class' => DummyCache::class]);
            Yii::$app->set('db', [
                'class' => Connection::class,
                'dsn' => 'mysql:host=127.0.0.1;port=1;dbname=humhub_unreachable',
                'username' => 'humhub',
                'password' => 'humhub',
            ]);
            Yii::$app->set('settings', ['class' => SettingsManager::class, 'moduleId' => 'base']);
            $this->assertNull(Yii::$app->settings->get(InstallationState::class), 'The settings could not be loaded');

            Yii::$app->set('db', $originalDb);
            $state = InstallationState::instance(true);

            $this->assertFalse($state->isDatabaseUnreachable());
            $this->assertTrue($state->hasState(InstallationState::STATE_INSTALLED));
            $this->assertSame('stored', Yii::$app->settings->get('installationStateTestValue'), 'The settings are loaded again');
        } finally {
            Yii::$app->set('db', $originalDb);
            Yii::$app->set('cache', $originalCache);
            Yii::$app->set('settings', $originalSettings);
            Yii::$app->settings->delete('installationStateTestValue');
            InstallationState::instance(true);
        }
    }

    /**
     * When the settings still cannot be loaded although the `setting` table exists, the state cannot be determined:
     * handled like an unreachable database (503) instead of presenting the installer.
     */
    public function testSettingsThatCannotBeLoadedAreNotTakenForNotInstalled(): void
    {
        $originalCache = Yii::$app->get('cache');
        $originalSettings = Yii::$app->get('settings');

        try {
            Yii::$app->set('cache', ['class' => DummyCache::class]);
            Yii::$app->set('settings', new class (['moduleId' => 'base']) extends SettingsManager {
                protected function loadValues(): void
                {
                    throw new \yii\db\Exception('SQLSTATE[HY000] [1040] Too many connections');
                }
            });

            $state = InstallationState::instance(true);

            $this->assertTrue($state->isDatabaseUnreachable());
            $this->assertFalse($state->hasState(InstallationState::STATE_INSTALLED));
        } finally {
            Yii::$app->set('cache', $originalCache);
            Yii::$app->set('settings', $originalSettings);
            InstallationState::instance(true);
        }
    }

    /**
     * A reachable database without the `setting` table (e.g. empty, fresh install): the settings cannot be loaded
     * either, but this is not an outage, so the installer is still offered.
     */
    public function testDatabaseWithoutSettingTableIsNotUnreachable(): void
    {
        $this->withDatabase(
            fn(Connection $db): array => [
                'class' => Connection::class,
                // A database that exists on every server and has no `setting` table
                'dsn' => preg_replace('/dbname=[^;]*/', 'dbname=information_schema', $db->dsn),
                'username' => $db->username,
                'password' => $db->password,
                'charset' => $db->charset,
            ],
            function (InstallationState $state): void {
                $this->assertFalse($state->isDatabaseUnreachable(), 'A database without tables is not an outage');
                $this->assertTrue($state->hasState(InstallationState::STATE_DATABASE_CONFIGURED));
                $this->assertFalse($state->hasState(InstallationState::STATE_DATABASE_CREATED));
            },
        );
    }

    /**
     * While the configured database is unreachable the installation state is unknown, so the installer itself
     * must answer 503 as well instead of offering to set up the instance again.
     */
    public function testInstallerIsNotOfferedWhileDatabaseIsUnreachable(): void
    {
        $this->withDatabase(
            fn(Connection $db): array => [
                'class' => Connection::class,
                'dsn' => 'mysql:host=127.0.0.1;port=1;dbname=humhub_unreachable',
                'username' => 'humhub',
                'password' => 'humhub',
            ],
            function (InstallationState $state): void {
                $module = Yii::$app->getModule('installer');
                $controller = new SetupController('setup', $module);
                $originalController = Yii::$app->controller;
                Yii::$app->controller = $controller;

                try {
                    $module->beforeAction(new InlineAction('database', $controller, 'actionDatabase'));
                    $this->fail('The installer must not be offered while the database is unreachable');
                } catch (HttpException $e) {
                    $this->assertSame(503, $e->statusCode);
                } finally {
                    Yii::$app->controller = $originalController;
                }
            },
        );
    }

    /**
     * Runs $assertions against a fresh InstallationState built on top of a
     * temporary database configuration, then restores the real components.
     * Caching is disabled so the settings manager cannot resolve the stored
     * state and is forced to probe the (broken) database.
     *
     * @param callable $dbConfigFactory fn(Connection $originalDb): array
     * @param callable $assertions      fn(InstallationState $state): void
     */
    private function withDatabase(callable $dbConfigFactory, callable $assertions): void
    {
        $originalDb = Yii::$app->get('db');
        $originalCache = Yii::$app->get('cache');
        $originalSettings = Yii::$app->get('settings');

        try {
            Yii::$app->set('cache', ['class' => DummyCache::class]);
            Yii::$app->set('db', $dbConfigFactory($originalDb));
            Yii::$app->set('settings', ['class' => SettingsManager::class, 'moduleId' => 'base']);

            $assertions(InstallationState::instance(true));
        } finally {
            Yii::$app->set('db', $originalDb);
            Yii::$app->set('cache', $originalCache);
            Yii::$app->set('settings', $originalSettings);
            InstallationState::instance(true);
        }
    }
}
