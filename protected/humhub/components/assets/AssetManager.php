<?php

namespace humhub\components\assets;

use humhub\components\fs\LocalMountConfig;
use humhub\components\VueRuntime;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemException;
use League\Flysystem\Visibility;
use Yii;
use yii\base\InvalidArgumentException;
use yii\base\InvalidConfigException;
use yii\helpers\FileHelper;

class AssetManager extends \yii\web\AssetManager
{
    public $appendTimestamp = true;

    /**
     * @var bool|null whether publish states are cached in `Yii::$app->cache`.
     *
     * Without the cache, every publish call verifies the published copy against the
     * filesystem (existence + modification time) — cheap for local mounts and fully
     * self-healing. For remote mounts (e.g. S3) these lookups are expensive, so
     * publish states are cached and invalidated explicitly instead.
     *
     * `null` (default) enables the cache only when the assets or data mount is
     * not a {@see \humhub\components\fs\LocalMountConfig}.
     */
    public ?bool $cachePublishState = null;

    /**
     * Cache key holding the current publish-state generation. `clear()` bumps the
     * generation, which invalidates all published entries at once without having
     * to enumerate them.
     */
    private const CACHE_VERSION_KEY = 'assetManager.published.version';
    private const CACHE_KEY_PREFIX = 'assetManager.published';

    private array $filesystemOptions = [
        'visibility' => Visibility::PUBLIC,
        'directory_visibility' => Visibility::PUBLIC,
    ];

    private FileSystem $fs;

    /**
     * Request-local memo of publish states. The authoritative state lives in
     * `Yii::$app->cache` as one entry per published path, so publishing and
     * unpublishing take effect immediately across web and console processes.
     */
    private array $_published = [];

    private ?int $_cacheVersion = null;

    public function init(): void
    {
        parent::init();

        $this->fs = Yii::$app->fs->getAssetsMount();
        $this->baseUrl = rtrim(Yii::getAlias(Yii::$app->fs->getAssetsMountConfig()->getBaseUrl()), '/');

        $this->cachePublishState ??= !(Yii::$app->fs->getAssetsMountConfig() instanceof LocalMountConfig)
            || !(Yii::$app->fs->getDataMountConfig() instanceof LocalMountConfig);

        if (empty($this->baseUrl)) {
            throw new InvalidArgumentException('Base URL must be set.');
        }

        if ($this->linkAssets) {
            throw new InvalidConfigException('Linking assets is not supported.');
        }
    }

    public function publish($path, $options = [])
    {
        $path = Yii::getAlias($path);
        // With the fingerprint of its Vue bundles: a publish state remembered for an older build is not the state of
        // this one
        $key = $path . $this->getBundleFingerprint($path);

        if (empty($options['forceCopy']) && ($published = $this->getPublished($key)) !== null) {
            //Yii::debug("Cached asset '{$path}'", __METHOD__);
            return $published;
        }

        Yii::debug("Publishing asset '{$path}'", __METHOD__);

        return $this->setPublished($key, parent::publish($path, $options));
    }

    /**
     * @inheritdoc
     *
     * The name of a directory with Vue bundles also depends on a fingerprint of the bundles. Yii derives the name
     * from the path and the modification time of the directory only, which an update replacing a bundle in `js/`
     * does not change: the copy of the old build would stay published, and be served under the URL of the new one
     * (`?v=<version>`), where browsers and proxies keep it for as long as assets are cached.
     *
     * Limitation: with a custom [[hashCallback]], such a directory is not published under the name the callback
     * returns, but under a hash of that name and the fingerprint.
     */
    protected function hash($path)
    {
        $hash = parent::hash($path);
        $fingerprint = $this->getBundleFingerprint($path);

        return $fingerprint === '' ? $hash : sprintf('%x', crc32($hash . '-' . $fingerprint));
    }

    private function getBundleFingerprint(string $path): string
    {
        return is_dir($path) ? VueRuntime::bundleFingerprint($path) : '';
    }

    protected function publishFile($src)
    {
        $dir = $this->hash($src);
        $fileName = basename($src);
        $dstDir = $this->basePath . DIRECTORY_SEPARATOR . $dir;
        $dstFile = $dstDir . DIRECTORY_SEPARATOR . $fileName;

        if (
            !$this->fs->fileExists($dstFile)
            || $this->fs->lastModified($dstFile) < @filemtime($src)
        ) {
            $this->fs->writeStream($dstFile, fopen($src, 'r'));
        }

        if ($this->appendTimestamp && ($timestamp = $this->fs->lastModified($dstFile)) > 0) {
            $fileName .= "?v=$timestamp";
        }

        return [$dstFile, $this->baseUrl . "/$dir/$fileName"];
    }

    protected function publishDirectory($src, $options)
    {
        $dstDir = $this->hash($src);

        $forceCopy = !empty($options['forceCopy']) || ($this->forceCopy && !isset($options['forceCopy']));

        if ($forceCopy || !$this->fs->directoryExists($dstDir)) {
            $currentLength = strlen($src);

            /*
            // Causes problem with Theme Rebuild, since Theme.CSS built and copied afterwards.
            if ($this->flySystem->has($dstDir)) {
                $this->flySystem->deleteDirectory($dstDir);
            }

            $folders = FileHelper::findDirectories($src);
            foreach ($folders as $folder) {
                $folder = substr($folder, $currentLength);
                $this->fs->createDirectory($dstDir . $folder, $this->filesystemOptions);
            }
            */

            $files = FileHelper::findFiles($src, $options);
            foreach ($files as $file) {
                $dstFile = substr((string) $file, $currentLength);
                $this->fs->writeStream($dstDir . $dstFile, fopen($file, 'r'), $this->filesystemOptions);
            }
        }

        return [$dstDir, $this->baseUrl . '/' . $dstDir];
    }

    /**
     * Returns the publish state of an AssetImage variant without any filesystem access,
     * or `null` if the variant has not been published yet.
     *
     * @return array|null [$dstFile, $url] as returned by `publishAssetImage()`
     */
    public function getPublishedAssetImage(string $fileNameWithOptions): ?array
    {
        return $this->getPublished($fileNameWithOptions);
    }

    /**
     * Publishes an AssetImage
     * We need a separate method here, because AssetImages may located in another FlySystem.
     */
    public function publishAssetImage(AssetImage $assetImage, string $fileNameWithOptions): array
    {
        if (($published = $this->getPublished($fileNameWithOptions)) !== null) {
            //Yii::debug("Cached asset image '{$fileNameWithOptions}'", __METHOD__);
            return $published;
        }

        //Yii::debug("Published asset image '{$fileNameWithOptions}'", __METHOD__);

        // Remove root dir, and hash e.g. '/uploads/profile_image/', to store all AssetImage types in an individual directory
        $dstDir = '_/' . hash('xxh32', $assetImage->path);
        $dstFile = $dstDir . DIRECTORY_SEPARATOR . basename($fileNameWithOptions);

        // Timestamp of an up-to-date published copy; `null` means it has to be (re)written.
        $timestamp = null;
        try {
            if ($this->fs->fileExists($dstFile)) {
                $dstModified = $this->fs->lastModified($dstFile);
                if ($dstModified >= $assetImage->fs->lastModified($fileNameWithOptions)) {
                    $timestamp = $dstModified;
                }
            }
        } catch (FilesystemException $e) {
            Yii::error($e->getMessage());
        }

        if ($timestamp === null) {
            $this->fs->writeStream(
                $dstFile,
                $assetImage->fs->readStream($fileNameWithOptions),
                $this->filesystemOptions,
            );

            try {
                $timestamp = $this->fs->lastModified($dstFile);
            } catch (FilesystemException) {
                $timestamp = time();
            }
        }

        // The file's own modification time keeps the URL stable across requests
        // (important without the publish-state cache) while still busting browser
        // caches whenever the published copy is rewritten.
        return $this->setPublished($fileNameWithOptions, [$dstFile, $this->baseUrl . '/' . $dstFile . '?t=' . $timestamp]);
    }


    public function unpublishAssetImage(AssetImage $assetImage, string $fileNameWithOptions): void
    {
        // Remove root dir, and hash e.g. '/uploads/profile_image/', to store all AssetImage types in an individual directory
        $dstDir = '_/' . hash('xxh32', $assetImage->path);
        $dstFile = $dstDir . DIRECTORY_SEPARATOR . basename($fileNameWithOptions);

        if ($this->fs->fileExists($dstFile)) {
            $this->fs->delete($dstFile);
        }

        $this->removePublished($fileNameWithOptions);
    }

    public function clear()
    {
        // Only remove the contents of the assets mount, not the mount directory itself.
        // Deleting the root would call rmdir() on the mount, which requires write permission
        // on its parent directory - not granted in some setups (e.g. Docker), causing the
        // clear cache action to fail with a "Permission denied" error.
        foreach ($this->fs->listContents('.')->toArray() as $item) {
            // Keep dot files such as the shipped `assets/.gitignore` - published assets never start with a dot.
            if (str_starts_with(basename($item->path()), '.')) {
                continue;
            }

            if ($item->isDir()) {
                $this->fs->deleteDirectory($item->path());
            } else {
                $this->fs->delete($item->path());
            }
        }

        $this->_published = [];

        if ($this->cachePublishState) {
            $this->_cacheVersion = $this->getCacheVersion() + 1;
            Yii::$app->cache->set(self::CACHE_VERSION_KEY, $this->_cacheVersion);
        }
    }

    private function getPublished(string $key): mixed
    {
        if (array_key_exists($key, $this->_published)) {
            return $this->_published[$key];
        }

        if (!$this->cachePublishState) {
            return null;
        }

        $published = Yii::$app->cache->get($this->buildCacheKey($key));

        return $this->_published[$key] = ($published === false ? null : $published);
    }

    private function setPublished(string $key, mixed $value): mixed
    {
        if ($this->cachePublishState) {
            Yii::$app->cache->set($this->buildCacheKey($key), $value);
        }

        return $this->_published[$key] = $value;
    }

    private function removePublished(string $key): void
    {
        unset($this->_published[$key]);

        if ($this->cachePublishState) {
            Yii::$app->cache->delete($this->buildCacheKey($key));
        }
    }

    private function buildCacheKey(string $key): array
    {
        return [self::CACHE_KEY_PREFIX, $this->getCacheVersion(), $key];
    }

    private function getCacheVersion(): int
    {
        return $this->_cacheVersion ??= (int) (Yii::$app->cache->get(self::CACHE_VERSION_KEY) ?: 1);
    }

    /**
     * Temporary Hack for dynamic CSS Compile
     *
     * @throws FilesystemException if the file cannot be written
     */
    public function fileWrite($file, $content)
    {
        $this->fs->write($this->normalizePath($file), $content, $this->filesystemOptions);
    }

    public function fileExists($file)
    {
        try {
            return $this->fs->has($this->normalizePath($file));
        } catch (FilesystemException $e) {
            print $e->getMessage();
            die();
        }
    }

    /**
     * Modification time of a published file, the counterpart of `filemtime()` -
     * published paths are relative to the assets mount, which may be remote (e.g. S3),
     * so they cannot be passed to native filesystem functions.
     *
     * Doubles as an existence check: a missing file has no modification time, which
     * saves a separate [[fileExists()]] round trip on remote mounts.
     *
     * @return int|null null if the file does not exist or has no modification time
     * @since 1.19
     */
    public function fileLastModified(string $file): ?int
    {
        try {
            return $this->fs->lastModified($this->normalizePath($file));
        } catch (FilesystemException) {
            return null;
        }
    }

    public function normalizePath(string $path): string
    {
        return str_starts_with($path, $this->basePath)
            ? substr($path, strlen($this->basePath))
            : $path;
    }
}
