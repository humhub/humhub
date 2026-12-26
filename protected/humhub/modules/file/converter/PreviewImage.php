<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2016 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\converter;

use Exception;
use humhub\helpers\Html;
use humhub\modules\admin\models\Log;
use humhub\modules\file\libs\ImageHelper;
use humhub\modules\file\models\File;
use humhub\modules\file\Module;
use Imagine\Image\Format;
use Yii;
use yii\imagine\Image;

/**
 * PreviewImage Converter
 *
 * @since 1.2
 * @author Luke
 */
class PreviewImage extends BaseConverter
{
    /**
     * The variant of the preview, see [[getId()]].
     *
     * @since 1.20
     */
    public const VARIANT = 'preview-image';

    /**
     * @inheritdoc
     */
    public function init()
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('file');

        $this->options['width'] = $module->imagePreviewMaxWidth;
        $this->options['height'] = $module->imagePreviewMaxHeight;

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
     * The URL of the preview without creating it: the download action creates it on its first
     * request. For a list of many images, whose previews [[getUrl()]] would all create while the
     * list is built.
     *
     * @since 1.20
     */
    public function getLazyUrl(): string
    {
        return $this->file === null ? '' : $this->file->getUrl(self::VARIANT);
    }

    /**
     * @inheritdoc
     */
    public function render($file = null)
    {
        if ($file) {
            $this->applyFile($file);
        }

        return Html::img($this->getUrl(), ['alt' => $this->getAltText()]);
    }

    protected function getAltText($file = null)
    {
        if ($file) {
            return Html::encode($file->file_name);
        }
        if ($this->file) {
            return Html::encode($this->file->file_name);
        }
        return '';
    }

    /**
     * @inheritdoc
     */
    protected function convert($fileName)
    {
        try {
            if (!$this->file->store->has($fileName)) {

                $content = $this->file->store->getContent();
                ImageHelper::checkMaxDimensionsOfContent($content);
                $image = Image::getImagine()->load($content);
                // Not kept in memory while the image is processed
                unset($content);
                ImageHelper::fixJpegOrientation($image, $this->file);
                ImageHelper::fixIccProfile($image);

                if ($image->getSize()->getHeight() > $this->options['height']) {
                    $image->resize($image->getSize()->heighten($this->options['height']));
                }

                if ($image->getSize()->getWidth() > $this->options['width']) {
                    $image->resize($image->getSize()->widen($this->options['width']));
                }

                $options = ['format' => 'png'];
                if (!($image instanceof \Imagine\Gd\Image) && count($image->layers()) > 1) {
                    $options = ['format' => 'gif', 'animated' => true];
                }

                $content = $image->get(Format::ID_PNG, $options);
                if (!is_string($content) || $content === '') {
                    // E.g. Imagick before 3.8.1 returns null when ImageMagick cannot encode the image
                    throw new Exception('The image could not be encoded.');
                }

                $this->file->store->setContent($content, $fileName);
            }
        } catch (Exception $ex) {
            $message = 'Could not convert file with id ' . $this->file->id . '. Error: ' . $ex->getMessage();
            $count = Log::find()->where(['message' => $message])->count();

            if ($count == 0) {
                Yii::warning($message);
            }
        }
    }

    /**
     * @inheritdoc
     */
    protected function canConvert(File $file)
    {
        return str_starts_with($file->mime_type, 'image/') && $file->store->has();
    }

    /**
     * Returns the gallery link to the original file, which the media viewer shows in its display version
     *
     * @param array $htmlOptions optional link html options
     * @return string the link
     */
    public function renderGalleryLink($htmlOptions = [])
    {
        $galleryOptions = ['data-ui-gallery' => 'gallery-' . $this->file->guid];

        $displayImage = new DisplayImage();
        if ($displayImage->applyFile($this->file)) {
            $galleryOptions['data-ui-gallery-src'] = $displayImage->getUrl();
        }

        return Html::a($this->render(), $this->file->getUrl(), array_merge($htmlOptions, $galleryOptions));
    }
}
