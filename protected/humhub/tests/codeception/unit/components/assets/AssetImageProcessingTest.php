<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components\assets;

use humhub\components\assets\AssetImage;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\helpers\FileHelper;
use yii\imagine\Image;

/**
 * Verifies the size of the images {@see AssetImage} stores: an image is decoded in every request
 * that renders a variant of it, so the stored master must never exceed its `masterOptions`.
 */
class AssetImageProcessingTest extends HumHubDbTestCase
{
    private const FILE = '/tests/asset-image-processing/test-image.jpg';

    private string $dataDir;

    private ?\Closure $restoreDriver = null;

    protected function _before()
    {
        parent::_before();

        $this->dataDir = Yii::getAlias('@runtime/asset-image-processing-test');
        FileHelper::removeDirectory($this->dataDir);
    }

    protected function _after()
    {
        if ($this->restoreDriver !== null) {
            ($this->restoreDriver)();
            $this->restoreDriver = null;
        }

        FileHelper::removeDirectory($this->dataDir);

        parent::_after();
    }

    public function testUploadIsStoredWithinMasterOptionsOnItsFirstWrite()
    {
        $image = $this->createAssetImage(['masterOptions' => ['maxWidth' => 100, 'maxHeight' => 50]]);
        $fs = $this->useRecordingFilesystem($image);

        $image->setByFile($this->createTempImage(400, 200));

        // A request that dies after a write of the full-size upload would leave it as the master
        $this->assertSame([[100, 50]], $fs->getWrittenSizes(self::FILE));
        $this->assertSame([100, 50], $this->getStoredSize($image));
    }

    public function testCurrentImageIsKeptWhenUploadCannotBeProcessed()
    {
        $image = $this->createAssetImage();
        $this->useRecordingFilesystem($image);
        $image->setByFile($this->createTempImage(400, 200));

        $file = $this->createTempImage(300, 300);
        file_put_contents($file, 'not an image');

        try {
            $image->setByFile($file);
            $this->fail('The file must be rejected');
        } catch (\Imagine\Exception\Exception|\yii\base\Exception) {
        }

        $this->assertSame([400, 200], $this->getStoredSize($image));

        // A valid image still replaces it
        $image->setByFile($this->createTempImage(100, 50));
        $this->assertSame([100, 50], $this->getStoredSize($image));
    }

    public function testUploadWithoutMasterOptionsIsStoredUnchanged()
    {
        $image = $this->createAssetImage();
        $fs = $this->useRecordingFilesystem($image);

        $image->setByFile($this->createTempImage(400, 200));

        $this->assertSame([[400, 200]], $fs->getWrittenSizes(self::FILE));
    }

    public function testJpegWithPaddedIccProfileIsStoredAsPng()
    {
        // The GD driver drops the ICC profile of an image
        if (!Image::getImagine() instanceof \Imagine\Imagick\Imagine) {
            $this->markTestSkipped('Requires the Imagick driver.');
        }

        // E.g. a photo of a Samsung Galaxy phone uploaded as login background
        $image = $this->createAssetImage(['file' => '/tests/asset-image-processing/test-image.png']);
        $this->useRecordingFilesystem($image);

        $image->setByFile(Yii::getAlias('@file/tests/codeception/_data/icc-profile-padded.jpg'));

        $size = getimagesizefromstring($image->fs->read('/tests/asset-image-processing/test-image.png'));
        $this->assertSame([40, 20, IMAGETYPE_PNG], [$size[0], $size[1], $size[2]]);
    }

    public function testCropIsLimitedToTheImage()
    {
        // The GD driver creates a crop of the requested size, also beyond the image (Imagick clips it)
        $this->useGdDriver();

        $image = $this->createAssetImage();
        $this->useRecordingFilesystem($image);
        $image->setByFile($this->createTempImage(300, 200));

        $image->crop(0, 0, 2000, 2000);
        $this->assertSame([300, 200], $this->getStoredSize($image));

        $image->crop(100, 50, 2000, 2000);
        $this->assertSame([200, 150], $this->getStoredSize($image));

        // A crop within the image is unchanged
        $image->crop(10, 20, 100, 50);
        $this->assertSame([50, 100], $this->getStoredSize($image));
    }

    public function testCropIsStoredWithinMasterOptions()
    {
        $image = $this->createAssetImage(['masterOptions' => ['maxWidth' => 100, 'maxHeight' => 50]]);
        $this->useRecordingFilesystem($image);

        // A master stored before the master options were applied on upload
        $image->fs->write(self::FILE, file_get_contents($this->createTempImage(400, 400)));

        $image->crop(0, 0, 300, 300);
        $this->assertSame([50, 50], $this->getStoredSize($image));
    }

    private function useGdDriver(): void
    {
        $driver = Image::$driver;
        Image::$driver = [Image::DRIVER_GD2];
        Image::setImagine(null);

        $this->restoreDriver = static function () use ($driver) {
            Image::$driver = $driver;
            Image::setImagine(null);
        };

        $this->assertInstanceOf(\Imagine\Gd\Imagine::class, Image::getImagine());
    }

    private function createAssetImage(array $config = []): AssetImage
    {
        return new AssetImage(array_merge([
            'file' => self::FILE,
            'defaultOptions' => ['width' => 40, 'height' => 40],
        ], $config));
    }

    /**
     * Lets the image use a filesystem in a directory of its own, which records the size of every image written.
     */
    private function useRecordingFilesystem(AssetImage $image): Filesystem
    {
        $image->fs = new class (new LocalFilesystemAdapter($this->dataDir)) extends Filesystem {
            private array $writtenSizes = [];

            public function write(string $location, string $contents, array $config = []): void
            {
                $size = getimagesizefromstring($contents);
                $this->writtenSizes[ltrim($location, '/')][] = $size ? [$size[0], $size[1]] : null;

                parent::write($location, $contents, $config);
            }

            public function getWrittenSizes(string $location): array
            {
                return $this->writtenSizes[ltrim($location, '/')] ?? [];
            }
        };

        return $image->fs;
    }

    private function getStoredSize(AssetImage $image): array
    {
        $size = getimagesizefromstring($image->fs->read(self::FILE));

        return [$size[0], $size[1]];
    }

    private function createTempImage(int $width, int $height): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'asset-image-test');
        imagejpeg(imagecreatetruecolor($width, $height), $tempFile);

        return $tempFile;
    }
}
