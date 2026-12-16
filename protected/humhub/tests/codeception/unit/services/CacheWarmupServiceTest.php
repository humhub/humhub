<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\services;

use humhub\assets\AppAsset;
use humhub\assets\JuiBootstrapBridgeAsset;
use humhub\modules\comment\assets\CommentAsset;
use humhub\services\CacheWarmupService;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\jui\JuiAsset;

/**
 * @see CacheWarmupService
 * @since 1.20
 */
class CacheWarmupServiceTest extends HumHubDbTestCase
{
    protected function _before(): void
    {
        parent::_before();

        Yii::$app->assetManager->clear();
    }

    public function testFindsTheBundlesOfTheCoreAndTheModules(): void
    {
        $classes = (new CacheWarmupService())->getAssetBundleClasses();

        $this->assertContains(AppAsset::class, $classes);
        $this->assertContains(CommentAsset::class, $classes);
    }

    public function testReportsAFailingDependencyUnderItsOwnClass(): void
    {
        $bundles = Yii::$app->assetManager->bundles;
        Yii::$app->assetManager->bundles[JuiAsset::class] = ['sourcePath' => '@humhub/does-not-exist'];

        try {
            $errors = (new CacheWarmupService())->warmAssetBundles();
        } finally {
            Yii::$app->assetManager->bundles = $bundles;
        }

        $this->assertArrayHasKey(JuiAsset::class, $errors);
        $this->assertArrayNotHasKey(JuiBootstrapBridgeAsset::class, $errors);
    }

    public function testPublishesAllBundles(): void
    {
        $this->assertSame([], (new CacheWarmupService())->warmAssetBundles());

        // The bundles of the core are published from its resources directory
        $this->assertTrue(Yii::$app->fs->getAssetsMount()->directoryExists($this->getPublishedDir('@humhub/resources')));
    }

    public function testPublishesTheModuleResources(): void
    {
        $this->assertSame([], (new CacheWarmupService())->warmModuleResources());

        $module = Yii::$app->getModule('marketplace');
        $this->assertTrue(Yii::$app->fs->getAssetsMount()->directoryExists($this->getPublishedDir($module->getAssetPath())));
    }

    public function testBuildsTheThemeCssOnlyWhenMissing(): void
    {
        $service = new CacheWarmupService();
        $cssFile = Yii::$app->view->theme->getPublishedResourcesPath() . '/css/theme.css';

        $this->assertTrue($service->warmTheme());
        $this->assertNotNull(Yii::$app->assetManager->fileLastModified($cssFile));

        $this->assertFalse($service->warmTheme());
    }

    public function testCachesTheSchemaOfAllTables(): void
    {
        $this->assertSame(
            count(Yii::$app->db->getSchema()->getTableNames()),
            (new CacheWarmupService())->warmSchemaCache(),
        );
    }

    private function getPublishedDir(string $path): string
    {
        $assetManager = Yii::$app->assetManager;

        // Like AssetManager::publish(), which hashes the resolved path
        return (fn() => $this->hash(realpath(Yii::getAlias($path))))->call($assetManager);
    }
}
