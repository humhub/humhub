<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\services;

use humhub\assets\AppAsset;
use humhub\modules\comment\assets\CommentAsset;
use humhub\services\CacheWarmupService;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

/**
 * @see CacheWarmupService
 * @since 1.20
 */
class CacheWarmupServiceTest extends HumHubDbTestCase
{
    protected function _before()
    {
        parent::_before();

        Yii::$app->assetManager->clear();
    }

    public function testFindsTheBundlesOfTheCoreAndTheModules()
    {
        $classes = (new CacheWarmupService())->getAssetBundleClasses();

        $this->assertContains(AppAsset::class, $classes);
        $this->assertContains(CommentAsset::class, $classes);
    }

    public function testPublishesAllBundles()
    {
        $this->assertSame([], (new CacheWarmupService())->warmAssetBundles());

        // The bundles of the core are published from its resources directory
        $this->assertTrue(Yii::$app->fs->getAssetsMount()->directoryExists($this->getPublishedDir('@humhub/resources')));
    }

    public function testPublishesTheModuleResources()
    {
        $this->assertSame([], (new CacheWarmupService())->warmModuleResources());

        $module = Yii::$app->getModule('marketplace');
        $this->assertTrue(Yii::$app->fs->getAssetsMount()->directoryExists($this->getPublishedDir($module->getAssetPath())));
    }

    public function testBuildsTheThemeCssOnlyWhenMissing()
    {
        $service = new CacheWarmupService();
        $cssFile = Yii::$app->view->theme->getPublishedResourcesPath() . '/css/theme.css';

        $this->assertTrue($service->warmTheme());
        $this->assertNotNull(Yii::$app->assetManager->fileLastModified($cssFile));

        $this->assertFalse($service->warmTheme());
    }

    public function testCachesTheSchemaOfAllTables()
    {
        $this->assertSame(
            count(Yii::$app->db->getSchema()->getTableNames()),
            (new CacheWarmupService())->warmSchemaCache(),
        );
    }

    private function getPublishedDir(string $path): string
    {
        $assetManager = Yii::$app->assetManager;

        return (fn() => $this->hash(Yii::getAlias($path)))->call($assetManager);
    }
}
