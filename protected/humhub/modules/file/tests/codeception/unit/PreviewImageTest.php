<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\file;

use humhub\modules\file\converter\PreviewImage;
use humhub\modules\file\models\File;
use humhub\modules\file\Module;
use humhub\modules\post\models\Post;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class PreviewImageTest extends HumHubDbTestCase
{
    public function testPreviewIsCreated(): void
    {
        $file = $this->createImageFile($this->createJpeg(200, 100));

        $previewImage = new PreviewImage();
        $this->assertTrue($previewImage->applyFile($file));
        $this->assertNotEmpty($previewImage->getUrl());

        // Only the preview, no trace of the attempt
        $this->assertSame([$previewImage->getId()], $file->store->getVariants());
    }

    public function testFailedConversionIsAttemptedOncePerStoredContent(): void
    {
        // A conversion may also fail by ending the request (time or memory limit)
        $file = $this->createImageFile('not an image');

        $previewImage = new PreviewImage();
        $this->assertTrue($previewImage->applyFile($file));
        $previewImage->getUrl();
        $this->assertFalse($file->store->has($previewImage->getId()));

        // Not attempted again on the next render
        $file->store->setContent($this->createJpeg(200, 100));
        $previewImage->getUrl();
        $this->assertFalse($file->store->has($previewImage->getId()));

        // A new content removes all variants and is converted
        $file->setStoredFileContent($this->createJpeg(200, 100));
        $previewImage->getUrl();
        $this->assertTrue($file->store->has($previewImage->getId()));
    }

    public function testFailedConversionIsAttemptedAgainAfterADay(): void
    {
        // E.g. a conversion that failed for a passing reason (a restart, a limit raised later)
        $file = $this->createImageFile('not an image');

        $previewImage = new PreviewImage();
        $this->assertTrue($previewImage->applyFile($file));
        $previewImage->getUrl();
        $marker = $previewImage->getId() . '-attempted';
        $this->assertTrue($file->store->has($marker));

        $file->store->setContent($this->createJpeg(200, 100));

        // Within a day the failed attempt is not repeated
        $file->store->setContent((string)(time() - 3600), $marker);
        $previewImage->getUrl();
        $this->assertFalse($file->store->has($previewImage->getId()));

        // After a day it is tried again, and the marker is gone with the successful conversion
        $file->store->setContent((string)(time() - 86400 - 60), $marker);
        $previewImage->getUrl();
        $this->assertTrue($file->store->has($previewImage->getId()));
        $this->assertFalse($file->store->has($marker));
    }

    public function testImageAboveMaxProcessingMegapixelsIsNotConverted(): void
    {
        $file = $this->createImageFile($this->createJpeg(200, 100));

        $module = $this->getFileModule();
        $maxProcessingMP = $module->imageMaxProcessingMP;
        // 20000 pixels exceed 0.01 megapixels (10485 pixels)
        $module->imageMaxProcessingMP = 0.01;

        try {
            $previewImage = new PreviewImage();
            $this->assertTrue($previewImage->applyFile($file));
            $previewImage->getUrl();
            $this->assertFalse($file->store->has($previewImage->getId()));
        } finally {
            $module->imageMaxProcessingMP = $maxProcessingMP;
        }
    }

    private function getFileModule(): Module
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('file');
        return $module;
    }

    private function createImageFile(string $content): File
    {
        $post = Post::findOne(['id' => 1]);

        $file = new File();
        $file->file_name = 'test.jpg';
        $file->mime_type = 'image/jpeg';
        $file->save();

        $post->fileManager->attach($file);
        $file->setStoredFileContent($content);

        return $file;
    }

    private function createJpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagejpeg($image);

        return ob_get_clean();
    }
}
