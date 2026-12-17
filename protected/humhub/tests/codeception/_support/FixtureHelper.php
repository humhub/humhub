<?php

declare(strict_types=1);

namespace tests\codeception\_support;

use Codeception\Module;
use humhub\modules\live\tests\codeception\fixtures\LiveFixture;
use humhub\modules\user\tests\codeception\fixtures\UserFullFixture;
use yii\test\FixtureTrait;
use yii\test\InitDbFixture;
use Yii;

/**
 * Populates the database with the fixtures a suite needs before its tests run, and unloads them
 * afterwards.
 *
 * Enabled by the core functional suite only; every other suite uses {@see DynamicFixtureHelper}.
 */
class FixtureHelper extends Module
{
    /**
     * Redeclare visibility because codeception includes all public methods that do not start with "_"
     * and are not excluded by module settings, in actor class.
     */
    use FixtureTrait {
        loadFixtures as public;
        fixtures as public;
        globalFixtures as public;
        createFixtures as public;
        unloadFixtures as protected;
        getFixtures as protected;
        getFixture as protected;
    }

    /**
     * Method called before any suite tests run. Loads User fixture login user
     * to use in acceptance and functional tests.
     * @param array $settings
     */
    public function _beforeSuite($settings = [])
    {
        // Prevents [ReflectionException] Class db does not exist for included module tests
        include __DIR__ . '/../functional/_bootstrap.php';
        $this->unloadFixtures();
        $this->loadFixtures();
    }

    /**
     * Method is called after all suite tests run
     */
    public function _afterSuite()
    {
        // The Yii2 module destroys the application after every single test
        // (Yii2::_after() -> Connector\Yii2::resetApplication()), so by the time the suite ends
        // there is no application - and therefore no DB connection - left to unload against.
        // Nothing is lost: with `cleanup` the Yii2 module already unloads after each test, and
        // _beforeSuite() unloads before it loads. The guard keeps this usable from a suite that
        // does keep its application.
        if (Yii::$app === null) {
            return;
        }

        $this->unloadFixtures();
    }

    /**
     * @inheritdoc
     */
    public function globalFixtures()
    {
        return [
            InitDbFixture::class,
        ];
    }

    /**
     * @inheritdoc
     */
    public function fixtures()
    {
        return [
            'user' => ['class' => UserFullFixture::class],
            'group' => ['class' => \humhub\modules\user\tests\codeception\fixtures\GroupFixture::class],
            'group_permission' => ['class' => \humhub\modules\user\tests\codeception\fixtures\GroupPermissionFixture::class],
            'settings' => ['class' => \humhub\tests\codeception\fixtures\SettingFixture::class],
            'space' => [ 'class' => \humhub\modules\space\tests\codeception\fixtures\SpaceFixture::class],
            'space_membership' => [ 'class' => \humhub\modules\space\tests\codeception\fixtures\SpaceMembershipFixture::class],
            'contentcontainer' => [ 'class' => \humhub\modules\content\tests\codeception\fixtures\ContentContainerFixture::class],
            'notification' => [ 'class' => \humhub\modules\notification\tests\codeception\fixtures\NotificationFixture::class],
            'activity' => [ 'class' => \humhub\modules\activity\tests\codeception\fixtures\ActivityFixture::class],
            'live' => [ 'class' => LiveFixture::class],
        ];
    }
}
