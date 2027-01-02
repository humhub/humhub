<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\converter;

use Exception;
use humhub\modules\admin\models\Log;
use humhub\modules\file\libs\FileHelper;
use humhub\modules\file\libs\ImageHelper;
use humhub\modules\file\models\File;
use humhub\modules\file\Module;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Imagine\Imagick\Imagine as ImagickImagine;
use Imagick;
use Throwable;
use Yii;
use yii\imagine\Image;

/**
 * The display version of an image, shown by the media viewer instead of a large original: scaled down to fit
 * `imageDisplayMaxWidth` × `imageDisplayMaxHeight` of the file module, in the original's format.
 *
 * The variant is created on its first request (`DownloadAction`), not while a page renders. An image within the bounds
 * gets none: its display URL serves the original, as it does for every file the converter doesn't apply to (GIF for
 * its animation, SVG, …). A failed conversion is not repeated until a new content is stored.
 *
 * Browsers can't show HEIC, HEIF and TIFF: these always get a JPEG variant, of their first page, upright, in sRGB, on
 * white instead of transparency. This needs the Imagick driver with ImageMagick reading the format; otherwise they get
 * no display version, as when they exceed the file module's `imageMaxProcessingMP`.
 *
 * @since 1.20
 */
class DisplayImage extends BaseConverter
{
    public const VARIANT = 'display-image';

    /**
     * The formats that are scaled down, each saved in its own format again
     */
    public const MIME_TYPES = [
        'image/jpeg' => 'jpeg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * The formats browsers can't show, always converted to JPEG, with their ImageMagick format
     */
    public const CONVERT_TO_JPEG_MIME_TYPES = [
        'image/heic' => 'HEIC',
        'image/heif' => 'HEIF',
        'image/tiff' => 'TIFF',
    ];

    private const DEFAULT_QUALITY = 85;

    /**
     * @var string[]|null the formats ImageMagick supports, read once as [[canConvert()]] runs for every listed file
     */
    private static ?array $imagickFormats = null;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        $module = $this->getModule();

        $this->options['width'] = $module->imageDisplayMaxWidth;
        $this->options['height'] = $module->imageDisplayMaxHeight;

        parent::init();
    }

    /**
     * @inheritdoc
     */
    public function getId()
    {
        return self::VARIANT;
    }

    /**
     * The URL of the display version. Unlike other converters it doesn't convert: the download creates the variant
     *
     * @inheritdoc
     */
    public function getUrl()
    {
        return $this->file === null ? '' : $this->file->getUrl(self::VARIANT);
    }

    /**
     * Creates the variant when the image exceeds the bounds and doesn't have it yet
     *
     * @return bool whether the file has the variant now; otherwise its original is the display version
     */
    public function prepare(): bool
    {
        if ($this->file === null || !$this->canConvert($this->file)) {
            return false;
        }

        // Within the bounds by the dimensions stored on upload: nothing to convert, so no marker of an attempt either
        $dimensions = isset(self::MIME_TYPES[$this->file->mime_type]) ? ImageHelper::getDimensions($this->file) : null;
        if ($dimensions !== null && $dimensions[0] <= $this->options['width'] && $dimensions[1] <= $this->options['height']) {
            return false;
        }

        // Converted once per stored content (see BaseConverter::getFilename()): a conversion that failed or ended the
        // request is not repeated by every request of the variant
        $this->getFilename();

        return $this->file->store->has(self::VARIANT);
    }

    /**
     * @inheritdoc
     */
    protected function convert($fileName)
    {
        if ($this->file->store->has($fileName)) {
            return;
        }

        try {
            if (isset(self::CONVERT_TO_JPEG_MIME_TYPES[$this->file->mime_type])) {
                $this->convertToJpeg($fileName);
                return;
            }

            $content = $this->file->store->getContent();

            // The size from the header, so an image within the bounds is not decoded
            $size = @getimagesizefromstring($content);
            if ($size === false || ($size[0] <= $this->options['width'] && $size[1] <= $this->options['height'])) {
                return;
            }

            ImageHelper::checkMaxDimensionsOfContent($content);
            $image = Image::getImagine()->load($content);
            ImageHelper::fixJpegOrientation($image, $this->file);
            $image = $image->thumbnail(new Box($this->options['width'], $this->options['height']), ImageInterface::THUMBNAIL_INSET);

            $format = self::MIME_TYPES[$this->file->mime_type];
            $this->file->store->setContent($image->get($format, $this->getSaveOptions($format)), $fileName);
        } catch (Throwable $ex) {
            $message = 'Could not create the display image of file with id ' . $this->file->id . '. Error: ' . $ex->getMessage();
            if (!Log::find()->where(['message' => $message])->exists()) {
                Yii::warning($message);
            }
        }
    }

    /**
     * @inheritdoc
     */
    protected function canConvert(File $file)
    {
        return (isset(self::MIME_TYPES[$file->mime_type]) || self::canConvertToJpeg($file->mime_type))
            && $file->store->has();
    }

    private static function canConvertToJpeg(?string $mimeType): bool
    {
        if (!isset(self::CONVERT_TO_JPEG_MIME_TYPES[$mimeType]) || !Image::getImagine() instanceof ImagickImagine) {
            return false;
        }

        self::$imagickFormats ??= Imagick::queryFormats();

        return in_array(self::CONVERT_TO_JPEG_MIME_TYPES[$mimeType], self::$imagickFormats, true);
    }

    /**
     * Saves the first page of the image as JPEG, within the bounds
     *
     * @throws Exception when the image has more pixels than the file module processes
     */
    private function convertToJpeg(string $fileName): void
    {
        // ImageMagick reads only the first page from a file (`[0]`), not from a blob
        $tempFile = FileHelper::getTempFile();

        try {
            $stream = $this->file->store->getContentStream();
            file_put_contents($tempFile, $stream);
            fclose($stream);

            // The size from the header, before the image is decoded
            $header = new Imagick();
            $header->pingImage($tempFile . '[0]');
            $maxMP = $this->getModule()->imageMaxProcessingMP;
            if (!empty($maxMP) && $header->getImageWidth() * $header->getImageHeight() > $maxMP * 1024 * 1024) {
                throw new Exception('Image more ' . $maxMP . ' megapixels cannot be processed!');
            }

            $imagick = new Imagick();
            $imagick->readImage($tempFile . '[0]');
        } finally {
            @unlink($tempFile);
        }

        // HEIC and HEIF are read upright already and report no orientation
        if (method_exists($imagick, 'autoOrient')) {
            $imagick->autoOrient();
            $imagick->setImageOrientation(Imagick::ORIENTATION_TOPLEFT);
        }

        if ($imagick->getImageColorspace() === Imagick::COLORSPACE_CMYK) {
            $imagick->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        }

        $imagick->setImageBackgroundColor('white');
        $imagick->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);

        if ($imagick->getImageWidth() > $this->options['width'] || $imagick->getImageHeight() > $this->options['height']) {
            $imagick->thumbnailImage($this->options['width'], $this->options['height'], true);
        }

        $imagick->setImageFormat('jpeg');
        $imagick->setImageCompressionQuality($this->getSaveOptions('jpeg')['jpeg_quality']);
        $this->file->store->setContent($imagick->getImageBlob(), $fileName);
    }

    private function getModule(): Module
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('file');

        return $module;
    }

    private function getSaveOptions(string $format): array
    {
        $module = $this->getModule();

        return match ($format) {
            'jpeg' => ['jpeg_quality' => $module->imageJpegQuality ?: self::DEFAULT_QUALITY],
            'webp' => ['webp_quality' => $module->imageWebpQuality ?: self::DEFAULT_QUALITY],
            'png' => $module->imagePngCompressionLevel !== null
                ? ['png_compression_level' => $module->imagePngCompressionLevel]
                : [],
        };
    }
}
