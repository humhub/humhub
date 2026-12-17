<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components\assets;

use humhub\components\assets\AssetManager;
use humhub\components\Module;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\helpers\FileHelper;

/**
 * Verifies that {@see Module::getImage()} serves a published copy of the module
 * image, whatever an asset bundle of the module published from the same
 * resources directory before, and the other way round.
 *
 * The resources directory and the image get the same modification time, as after
 * an unzip, so that a file would get the directory's hash in Yii's hashing.
 */
class ModuleImagePublishTest extends HumHubDbTestCase
{
    private const MTIME = 1765000000;

    private string $basePath;

    /**
     * @var string[] directories on the assets mount the test published to
     */
    private array $publishedDirs = [];

    protected function _before()
    {
        parent::_before();

        $this->basePath = Yii::getAlias('@runtime/tests/module-image-publish/' . uniqid());
        FileHelper::createDirectory($this->basePath . '/resources/js');
        copy(Yii::getAlias('@humhub/resources/img/default_module.jpg'), $this->basePath . '/resources/module_image.png');
        file_put_contents($this->basePath . '/resources/js/module.js', '// module script');
        touch($this->basePath . '/resources/module_image.png', self::MTIME);
        touch($this->basePath . '/resources', self::MTIME);
    }

    protected function _after()
    {
        $this->publishedDirs[] = $this->getMountPath(
            Yii::$app->assetManager->getPublishedUrl($this->basePath . '/resources'),
        );
        foreach (array_unique(array_map(fn($path) => strtok($path, '/'), $this->publishedDirs)) as $dir) {
            Yii::$app->fs->getAssetsMount()->deleteDirectory($dir);
        }
        FileHelper::removeDirectory(dirname($this->basePath));

        parent::_after();
    }

    public function testImageIsPublishedAfterAFilteredPublishOfTheResourcesDirectory()
    {
        // An asset bundle with `sourcePath` = the module resources and an `only` filter
        $this->publishFilteredResources();

        $url = $this->createModule()->getImage();

        $this->assertStringContainsString('module_image.png', $url);
        $this->assertTrue($this->isServed($url), 'The module image URL points to a published file');
    }

    public function testFilteredPublishOfTheResourcesDirectoryAfterTheImage()
    {
        $this->assertTrue($this->isServed($this->createModule()->getImage()));

        $published = $this->publishFilteredResources();

        $this->assertTrue($this->isServed($published[1] . '/js/module.js'), 'The resources are published after the image');
    }

    public function testImageIsPublishedWithoutOtherResources()
    {
        $url = $this->createModule()->getImage();

        $this->assertTrue($this->isServed($url), 'The module image URL points to a published file');
        $this->assertFalse(
            $this->isServed(Yii::$app->assetManager->getPublishedUrl($this->basePath . '/resources') . '/js/module.js'),
            'Rendering the module image does not publish the other resources',
        );
    }

    public function testPublishAssetsRefreshesTheCachedImage()
    {
        // Publish states are cached on remote (e.g. S3) mounts
        $this->freshAssetManager();
        $module = $this->createModule();
        $url = $module->getImage();
        $this->assertTrue($this->isServed($url));

        // A module update ships a changed image, then "Flush assets" or the update itself
        // publishes the module assets in a new request
        touch($this->basePath . '/resources/module_image.png', self::MTIME + 60);
        $this->freshAssetManager();
        $this->assertSame($url, $module->getImage(), 'The publish state is cached');

        $module->publishAssets(true);

        $refreshedUrl = $module->getImage();
        $this->assertNotSame($url, $refreshedUrl);
        $this->assertTrue($this->isServed($refreshedUrl));
    }

    public function testChangedImageIsPublishedAgain()
    {
        // Local mounts: no publish-state cache
        $this->freshAssetManager(false);
        $module = $this->createModule();
        $url = $module->getImage();
        $this->assertTrue($this->isServed($url));

        // A module update ships a changed image
        $source = $this->basePath . '/resources/module_image.png';
        copy(Yii::getAlias('@humhub/resources/img/default_space.jpg'), $source);
        touch($source, self::MTIME + 60);
        $this->freshAssetManager(false);

        $changedUrl = $module->getImage();
        $this->assertNotSame($url, $changedUrl);
        $this->assertTrue($this->isServed($changedUrl));
        $this->assertSame(
            file_get_contents($source),
            Yii::$app->fs->getAssetsMount()->read($this->getMountPath($changedUrl)),
        );
    }

    public function testDefaultImageWithoutModuleImage()
    {
        unlink($this->basePath . '/resources/module_image.png');

        $this->assertStringContainsString('default_module.jpg', $this->createModule()->getImage());
    }

    private function createModule(): Module
    {
        $module = new Module('module-image-publish-test');
        $module->setBasePath($this->basePath);

        return $module;
    }

    /**
     * Simulates a new request: a manager with an empty request-local memo, with the
     * publish-state cache of remote (e.g. S3) mounts or without it, like local mounts
     */
    private function freshAssetManager(bool $cachePublishState = true): void
    {
        Yii::$app->set('assetManager', [
            'class' => AssetManager::class,
            'basePath' => Yii::$app->assetManager->basePath,
            'cachePublishState' => $cachePublishState,
        ]);
    }

    private function publishFilteredResources(): array
    {
        return Yii::$app->assetManager->publish($this->basePath . '/resources', ['only' => ['js/*']]);
    }

    /**
     * Whether the given asset URL points to a file on the assets mount
     */
    private function isServed(string $url): bool
    {
        $path = $this->getMountPath($url);
        $this->publishedDirs[] = $path;

        return Yii::$app->fs->getAssetsMount()->fileExists($path);
    }

    private function getMountPath(string $url): string
    {
        $baseUrl = Yii::$app->assetManager->baseUrl;
        $this->assertStringStartsWith($baseUrl . '/', $url);

        return strtok(substr($url, strlen((string) $baseUrl) + 1), '?');
    }
}
