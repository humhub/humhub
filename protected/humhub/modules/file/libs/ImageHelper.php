<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2021 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\libs;

use humhub\modules\file\models\File;
use humhub\modules\file\Module;
use Imagine\Image\ImageInterface;
use Yii;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\imagine\Image;

/**
 * Class ImageHelper
 *
 * @since 1.5.2
 * @package humhub\modules\file\libs
 */
class ImageHelper
{
    /**
     * Fix orientation of JPEG images based on EXIF information
     *
     * @see https://github.com/yiisoft/yii2-imagine/issues/44
     * @param $image ImageInterface
     * @param $file File|string
     * @throws InvalidConfigException
     */
    public static function fixJpegOrientation($image, $file)
    {
        if ($file instanceof File) {
            if ($file->mime_type !== 'image/jpeg') {
                return;
            }
            try {
                $file = $file->store->getContentStream();
            } catch (\Exception) {
                return;
            }
        } elseif (is_string($file) && file_exists($file)) {
            if (FileHelper::getMimeType($file) !== 'image/jpeg') {
                return;
            }
        } else {
            return;
        }

        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($file);
            if (!empty($exif['Orientation'])) {
                switch ($exif['Orientation']) {
                    case 3:
                        $image->rotate(180);
                        break;
                    case 6:
                        $image->rotate(90);
                        break;
                    case 8:
                        $image->rotate(-90);
                        break;
                }

                if ($image instanceof \Imagine\Imagick\Image) {
                    /** @var \Imagine\Imagick\Image $image */
                    $image->getImagick()->setImageOrientation(1);
                }
            }
        }

        if (is_resource($file)) {
            fclose($file);
        }
    }

    /**
     * Removes the bytes that follow the ICC profile of an image, as in the photos of Samsung Galaxy phones:
     * libpng 1.6.47 and later refuse to write a PNG whose profile is longer than the length it declares.
     *
     * @param ImageInterface $image
     * @since 1.19.7
     */
    public static function fixIccProfile(ImageInterface $image): void
    {
        // The GD driver drops the profile; the Gmagick driver is not covered
        if (!$image instanceof \Imagine\Imagick\Image) {
            return;
        }

        $imagick = $image->getImagick();
        $profile = $imagick->getImageProfiles('icc')['icc'] ?? '';

        // The header of a profile (128 bytes and the tag count) starts with the length of the profile
        $length = strlen($profile) >= 132 ? unpack('N', $profile)[1] : 0;
        if ($length >= 132 && $length < strlen($profile)) {
            $imagick->setImageProfile('icc', substr($profile, 0, $length));
        }
    }

    /**
     * Scales down a file image if necessary.
     * The limits can be defined in the File Module class.
     *
     * @param $file File
     * @since 1.7
     */
    public static function downscaleImage($file)
    {
        if (!str_starts_with((string) $file->mime_type, 'image/')) {
            return;
        }

        /** @var Module $module */
        $module = Yii::$app->getModule('file');

        // Is used to avoid saving without any configured scaling option.
        $isModified = false;

        $imagineOptions = [];
        if ($file->mime_type === 'image/jpeg') {
            if (!empty($module->imageJpegQuality)) {
                $imagineOptions['jpeg_quality'] = $module->imageJpegQuality;
                $isModified = true;
            }
            $imagineOptions['format'] = 'jpeg';
        } elseif ($file->mime_type === 'image/png') {
            if (!empty($module->imagePngCompressionLevel)) {
                $imagineOptions['png_compression_level'] = $module->imagePngCompressionLevel;
                $isModified = true;
            }
            $imagineOptions['format'] = 'png';
        } elseif ($file->mime_type === 'image/webp') {
            if (!empty($module->imageWebpQuality)) {
                $imagineOptions['webp_quality'] = $module->imageWebpQuality;
                $isModified = true;
            }
            $imagineOptions['format'] = 'webp';
        } elseif ($file->mime_type === 'image/gif') {
            $imagineOptions = ['format' => 'gif'];
        } else {
            return;
        }

        try {
            $image = Image::getImagine()->load($file->store->getContent());
        } catch (\Exception $ex) {
            Yii::error('Could not open image ' . $file->store->get() . '. Error: ' . $ex->getMessage(), 'file');
            return;
        }

        static::fixJpegOrientation($image, $file);

        if ($module->imageMaxResolution !== null) {
            $maxResolution = explode('x', $module->imageMaxResolution, 2);
            if (empty($maxResolution)) {
                throw new InvalidConfigException('Invalid max. image resolution configured!');
            }

            if ($image->getSize()->getWidth() > $maxResolution[0]) {
                $image->resize($image->getSize()->widen($maxResolution[0]));
                $isModified = true;
            }

            if ($image->getSize()->getHeight() > $maxResolution[1]) {
                $image->resize($image->getSize()->heighten($maxResolution[1]));
                $isModified = true;
            }
        }

        if ($isModified) {
            $file->store->setContent($image->get($imagineOptions['format'], $imagineOptions));
            $file->updateAttributes(['size' => $file->store->fileSize()]);
        }

    }

    /**
     * @param string $filePath
     * @return bool
     * @throws Exception
     */
    public static function checkMaxDimensions(string $filePath): bool
    {
        /* @var $module Module */
        $module = Yii::$app->getModule('file');

        // Don't allow to process an image more X megapixels
        if (!empty($module->imageMaxProcessingMP)
            && !empty($filePath)
            && is_file($filePath)
            && ($imageSize = @getimagesize($filePath))
            && isset($imageSize[0], $imageSize[1])
            && $imageSize[0] * $imageSize[1] > $module->imageMaxProcessingMP * 1024 * 1024) {
            throw new Exception('Image more ' . $module->imageMaxProcessingMP . ' megapixels cannot be processed!');
        }

        return true;
    }

}
