<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\file;

use humhub\modules\file\converter\DisplayImage;
use humhub\modules\file\models\File;
use humhub\modules\file\serializers\FileSerializer;
use humhub\modules\file\Module;
use humhub\modules\post\models\Post;
use Imagick;
use ImagickPixel;
use Imagine\Gd\Imagine as GdImagine;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\imagine\Image;

class DisplayImageTest extends HumHubDbTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->getFileModule()->imageDisplayMaxWidth = 100;
        $this->getFileModule()->imageDisplayMaxHeight = 100;
    }

    protected function tearDown(): void
    {
        $this->getFileModule()->imageDisplayMaxWidth = 2048;
        $this->getFileModule()->imageDisplayMaxHeight = 2048;
        $this->getFileModule()->imageMaxProcessingMP = 64;
        parent::tearDown();
    }

    public function testLargeImageGetsAVariantWithinTheBounds(): void
    {
        $file = $this->createImageFile($this->createImage('jpeg', 300, 150), 'image/jpeg');

        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());

        $image = Image::getImagine()->load($file->store->getContent(DisplayImage::VARIANT));
        $this->assertSame(100, $image->getSize()->getWidth());
        $this->assertSame(50, $image->getSize()->getHeight());
    }

    public function testVariantKeepsTheFormat(): void
    {
        $file = $this->createImageFile($this->createImage('png', 300, 150), 'image/png');

        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());

        $this->assertSame('image/png', getimagesizefromstring($file->store->getContent(DisplayImage::VARIANT))['mime']);
    }

    public function testImageWithinTheBoundsGetsNoVariant(): void
    {
        $file = $this->createImageFile($this->createImage('png', 80, 40), 'image/png');

        $this->assertFalse((new DisplayImage(['file' => $file]))->prepare());
        $this->assertFalse($file->store->has(DisplayImage::VARIANT));
        $this->assertSame([], $file->store->getVariants(), 'Not even the marker of an attempt');
    }

    public function testImageAboveTheProcessingLimitGetsNoVariant(): void
    {
        // 0.01 MP = 10486 pixels, the image has 45000
        $this->getFileModule()->imageMaxProcessingMP = 0.01;
        $file = $this->createImageFile($this->createImage('jpeg', 300, 150), 'image/jpeg');

        $this->assertFalse((new DisplayImage(['file' => $file]))->prepare());
        $this->assertFalse($file->store->has(DisplayImage::VARIANT));
    }

    public function testFailedConversionIsAttemptedOncePerStoredContent(): void
    {
        // A conversion may also fail by ending the request (time or memory limit)
        $file = $this->createImageFile('not an image', 'image/jpeg');

        $this->assertFalse((new DisplayImage(['file' => $file]))->prepare());
        // The marker of the attempt is a variant like any other, e.g. in the list of the API
        $this->assertSame(
            [DisplayImage::VARIANT . '-attempted'],
            array_column(FileSerializer::variants($file), 'name'),
        );

        // Not attempted again on the next request
        $file->store->setContent($this->createImage('jpeg', 300, 150));
        $this->assertFalse((new DisplayImage(['file' => $file]))->prepare());
        $this->assertFalse($file->store->has(DisplayImage::VARIANT));

        // A new content removes all variants and is converted
        $file->setStoredFileContent($this->createImage('jpeg', 300, 150));
        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());
        $this->assertSame([DisplayImage::VARIANT], $file->store->getVariants());
    }

    public function testGifIsShownAsItIs(): void
    {
        $file = $this->createImageFile($this->createImage('gif', 300, 150), 'image/gif');

        $this->assertFalse((new DisplayImage())->applyFile($file));
        $this->assertFalse((new DisplayImage(['file' => $file]))->prepare());
        $this->assertFalse($file->store->has(DisplayImage::VARIANT));
    }

    public function testUrlDoesNotConvert(): void
    {
        $file = $this->createImageFile($this->createImage('jpeg', 300, 150), 'image/jpeg');

        $url = (new DisplayImage(['file' => $file]))->getUrl();

        $this->assertStringContainsString('variant=' . DisplayImage::VARIANT, $url);
        $this->assertStringContainsString('guid=' . $file->guid, $url);
        $this->assertFalse($file->store->has(DisplayImage::VARIANT));
    }

    public function testOrientationIsFixed(): void
    {
        $this->getFileModule()->imageDisplayMaxWidth = 30;
        $this->getFileModule()->imageDisplayMaxHeight = 30;
        // 40×20, EXIF orientation 6: shown as 20×40
        $file = $this->createImageFile(file_get_contents(__DIR__ . '/../_data/exif-orientation-6.jpg'), 'image/jpeg');

        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());

        $image = Image::getImagine()->load($file->store->getContent(DisplayImage::VARIANT));
        $this->assertSame(15, $image->getSize()->getWidth());
        $this->assertSame(30, $image->getSize()->getHeight());
    }

    public function testSmallTiffIsConvertedToJpeg(): void
    {
        $file = $this->createImageFile($this->createImagickImage('tiff', 50, 30), 'image/tiff');

        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());

        $size = getimagesizefromstring($file->store->getContent(DisplayImage::VARIANT));
        $this->assertSame('image/jpeg', $size['mime']);
        $this->assertSame([50, 30], [$size[0], $size[1]]);
    }

    public function testLargeTiffIsScaledDown(): void
    {
        $file = $this->createImageFile($this->createImagickImage('tiff', 300, 150), 'image/tiff');

        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());

        $size = getimagesizefromstring($file->store->getContent(DisplayImage::VARIANT));
        $this->assertSame([100, 50], [$size[0], $size[1]]);
    }

    public function testTiffOrientationIsApplied(): void
    {
        $file = $this->createImageFile($this->createImagickImage('tiff', 40, 20, function (Imagick $imagick): void {
            $imagick->setImageOrientation(Imagick::ORIENTATION_RIGHTTOP);
        }), 'image/tiff');

        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());

        $variant = $this->readVariant($file);
        $this->assertSame([20, 40], [$variant->getImageWidth(), $variant->getImageHeight()]);
        $this->assertContains($variant->getImageOrientation(), [Imagick::ORIENTATION_UNDEFINED, Imagick::ORIENTATION_TOPLEFT]);
    }

    public function testMultiPageTiffShowsTheFirstPage(): void
    {
        $this->requireImagickFormat('TIFF');
        $pages = new Imagick();
        foreach (['red' => 30, 'lime' => 40, 'blue' => 50] as $color => $width) {
            $pages->newImage($width, 20, $color);
            $pages->setImageFormat('tiff');
        }
        $file = $this->createImageFile($pages->getImagesBlob(), 'image/tiff');

        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());

        $variant = $this->readVariant($file);
        $this->assertSame(1, $variant->getNumberImages());
        $this->assertSame(30, $variant->getImageWidth());
        $this->assertColor([255, 0, 0], $variant);
    }

    public function testTransparentTiffGetsAWhiteBackground(): void
    {
        $file = $this->createImageFile($this->createImagickImage('tiff', 20, 20, null, 'transparent'), 'image/tiff');

        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());

        $this->assertColor([255, 255, 255], $this->readVariant($file));
    }

    public function testCmykTiffIsConvertedToSrgb(): void
    {
        $file = $this->createImageFile($this->createImagickImage('tiff', 20, 20, function (Imagick $imagick): void {
            $imagick->transformImageColorspace(Imagick::COLORSPACE_CMYK);
        }, 'red'), 'image/tiff');

        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());

        $variant = $this->readVariant($file);
        $this->assertSame(Imagick::COLORSPACE_SRGB, $variant->getImageColorspace());
        $this->assertColor([255, 0, 0], $variant);
    }

    public function testHeifIsConvertedUprightToJpeg(): void
    {
        // An AVIF image is a HEIF file. ImageMagick can't write HEIC (HEVC), but reads both with libheif, which
        // applies the rotation and reports no orientation: the variant must not be rotated a second time
        $this->requireImagickFormat('HEIF');
        $file = $this->createImageFile($this->createImagickImage('avif', 40, 20, function (Imagick $imagick): void {
            $imagick->setImageOrientation(Imagick::ORIENTATION_RIGHTTOP);
        }), 'image/heif');

        $this->assertTrue((new DisplayImage(['file' => $file]))->prepare());

        $variant = $this->readVariant($file);
        $this->assertSame('JPEG', $variant->getImageFormat());
        $this->assertSame([20, 40], [$variant->getImageWidth(), $variant->getImageHeight()]);
    }

    public function testTiffOverTheProcessingLimitGetsNoVariant(): void
    {
        // 0.01 MP = 10486 pixels
        $this->getFileModule()->imageMaxProcessingMP = 0.01;
        $file = $this->createImageFile($this->createImagickImage('tiff', 120, 100), 'image/tiff');

        $this->assertFalse((new DisplayImage(['file' => $file]))->prepare());
        $this->assertFalse($file->store->has(DisplayImage::VARIANT));
    }

    public function testTiffGetsNoVariantWithoutImagick(): void
    {
        $file = $this->createImageFile($this->createImagickImage('tiff', 300, 150), 'image/tiff');
        $imagine = Image::getImagine();
        Image::setImagine(new GdImagine());

        try {
            $this->assertFalse((new DisplayImage())->applyFile($file));
            $this->assertFalse((new DisplayImage(['file' => $file]))->prepare());
        } finally {
            Image::setImagine($imagine);
        }

        $this->assertFalse($file->store->has(DisplayImage::VARIANT));
    }

    private function getFileModule(): Module
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('file');
        return $module;
    }

    private function createImageFile(string $content, string $mimeType): File
    {
        $file = new File();
        $file->file_name = 'test.' . substr($mimeType, strlen('image/'));
        $file->mime_type = $mimeType;
        $file->save();

        Post::findOne(['id' => 1])->fileManager->attach($file);
        $file->setStoredFileContent($content);

        return $file;
    }

    private function createImage(string $format, int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        match ($format) {
            'jpeg' => imagejpeg($image),
            'png' => imagepng($image),
            'gif' => imagegif($image),
        };

        return ob_get_clean();
    }

    private function requireImagickFormat(string $format): void
    {
        if (!extension_loaded('imagick') || !in_array($format, Imagick::queryFormats(), true)) {
            $this->markTestSkipped('ImageMagick does not support ' . $format);
        }
    }

    private function createImagickImage(string $format, int $width, int $height, ?callable $modify = null, string $color = 'gray'): string
    {
        $this->requireImagickFormat(strtoupper($format));
        $imagick = new Imagick();
        $imagick->newImage($width, $height, new ImagickPixel($color));
        $imagick->setImageFormat($format);
        if ($modify !== null) {
            $modify($imagick);
        }

        try {
            return $imagick->getImageBlob();
        } catch (\ImagickException $ex) {
            $this->markTestSkipped('ImageMagick cannot write ' . $format . ': ' . $ex->getMessage());
        }
    }

    private function readVariant(File $file): Imagick
    {
        $imagick = new Imagick();
        $imagick->readImageBlob($file->store->getContent(DisplayImage::VARIANT));
        $this->assertSame('JPEG', $imagick->getImageFormat());

        return $imagick;
    }

    /**
     * @param int[] $rgb
     */
    private function assertColor(array $rgb, Imagick $imagick): void
    {
        $color = $imagick->getImagePixelColor(5, 5)->getColor();
        foreach (['r', 'g', 'b'] as $i => $channel) {
            $this->assertEqualsWithDelta($rgb[$i], $color[$channel], 10, 'Channel ' . $channel);
        }
    }
}
