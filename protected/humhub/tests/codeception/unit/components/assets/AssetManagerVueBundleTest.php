<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components\assets;

use humhub\components\assets\AssetManager;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\helpers\FileHelper;
use yii\helpers\Json;

/**
 * A directory with Vue bundles is published per build: the URL of a bundle carries the version of its build
 * (`?v=<version>`), so the copy of an older build must never be served under it.
 */
class AssetManagerVueBundleTest extends HumHubDbTestCase
{
    private const MTIME = 1700000000;

    private string $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->source = Yii::getAlias('@runtime/vue-bundle-test-' . uniqid()) . '/resources';
        FileHelper::createDirectory($this->source . '/js');
    }

    protected function tearDown(): void
    {
        FileHelper::removeDirectory(dirname($this->source));
        Yii::$app->assetManager->clear();

        parent::tearDown();
    }

    public function testANewBuildIsPublishedAnew(): void
    {
        $fs = Yii::$app->fs->getAssetsMount();

        $this->writeBuild('first', 'aaaaaaaaaaaa');
        $firstDir = $this->publish();
        $this->assertSame('first', $fs->read($firstDir . '/js/humhub.example.vue.js'));

        // An update replaces the files in `js/`: neither the path nor the modification time of the directory change
        $this->writeBuild('second', 'bbbbbbbbbbbb');
        $secondDir = $this->publish();

        $this->assertNotSame($firstDir, $secondDir);
        $this->assertSame('second', $fs->read($secondDir . '/js/humhub.example.vue.js'));
    }

    /**
     * On remote mounts the publish state comes from the cache: the state of the older build is not the state of
     * the new one.
     */
    public function testANewBuildIsPublishedAnewWithCachedPublishStates(): void
    {
        $this->writeBuild('first', 'aaaaaaaaaaaa');
        $firstDir = $this->publish(true);
        $this->assertSame($firstDir, $this->publish(true));

        $this->writeBuild('second', 'bbbbbbbbbbbb');
        $secondDir = $this->publish(true);

        $this->assertNotSame($firstDir, $secondDir);
        $this->assertSame('second', Yii::$app->fs->getAssetsMount()->read($secondDir . '/js/humhub.example.vue.js'));
    }

    /**
     * The name follows the bundle itself: an update may have replaced it while its manifest is still the old one.
     */
    public function testAReplacedBundleIsPublishedAnewBeforeItsManifestFollows(): void
    {
        $this->writeBuild('first', 'aaaaaaaaaaaa');
        $firstDir = $this->publish();

        file_put_contents($this->source . '/js/humhub.example.vue.js', 'second');
        touch($this->source . '/js', self::MTIME);
        $secondDir = $this->publish();

        $this->assertNotSame($firstDir, $secondDir);
        $this->assertSame('second', Yii::$app->fs->getAssetsMount()->read($secondDir . '/js/humhub.example.vue.js'));
    }

    /**
     * A manifest that cannot be read does not stop the directory from being published.
     */
    public function testABrokenManifestDoesNotBreakPublishing(): void
    {
        $this->writeBuild('first', 'aaaaaaaaaaaa');
        file_put_contents($this->source . '/js/humhub.example.vue.json', '{"version":');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{1,8}$/', $this->publish());
    }

    public function testTheSameBuildKeepsItsDirectory(): void
    {
        $this->writeBuild('first', 'aaaaaaaaaaaa');
        $firstDir = $this->publish();
        $secondDir = $this->publish();

        $this->assertSame($firstDir, $secondDir);
    }

    /**
     * A directory without Vue bundles keeps the name Yii gives it.
     */
    public function testADirectoryWithoutBundlesIsNamedByPathAndTime(): void
    {
        file_put_contents($this->source . '/js/legacy.js', 'legacy');
        touch($this->source, self::MTIME);

        $this->assertSame(sprintf('%x', crc32($this->source . self::MTIME . Yii::getVersion() . '|')), $this->publish());
    }

    /**
     * Publishes as a new request does: nothing is remembered from the publish before.
     */
    private function publish(?bool $cachePublishState = null): string
    {
        Yii::$app->runtimeCache->flush();

        $assetManager = new AssetManager([
            'basePath' => Yii::$app->assetManager->basePath,
            'cachePublishState' => $cachePublishState,
        ]);

        return $assetManager->publish($this->source)[0];
    }

    private function writeBuild(string $content, string $version): void
    {
        file_put_contents($this->source . '/js/humhub.example.vue.js', $content);
        file_put_contents($this->source . '/js/humhub.example.vue.json', Json::encode(['version' => $version, 'components' => ['Example']]));
        touch($this->source . '/js', self::MTIME);
        touch($this->source, self::MTIME);
    }
}
