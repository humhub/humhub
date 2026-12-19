<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2016 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\converter;

use humhub\modules\file\Module;
use Yii;
use humhub\modules\file\models\File;
use yii\base\BaseObject;

/**
 * BaseConverter
 *
 * @since 1.2
 * @author Luke
 */
abstract class BaseConverter extends BaseObject
{
    /**
     * Suffix of the variant marking a conversion as attempted, see [[getFilename()]]
     */
    private const ATTEMPT_SUFFIX = '-attempted';

    /**
     * Seconds after which a failed conversion is attempted again, see [[getFilename()]]
     */
    private const ATTEMPT_RETRY_AFTER = 86400;

    /**
     * @var File the file record
     */
    public $file;

    /**
     * All options used for the converted file variant.
     * These values also produce the unique ID of the cached returned file.
     *
     * @var array the converter options
     */
    public $options = [];

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        /** @var Module $module */
        $module = Yii::$app->getModule('file');

        if (!empty($module->converterOptions[static::class])) {
            Yii::configure($this, $module->converterOptions[static::class]);
        }
    }

    /**
     * Convert file
     */
    abstract protected function convert($fileName);

    /**
     * Returns if the given file can be converted
     */
    abstract protected function canConvert(File $file);

    /**
     * Returns the filename of the converted file.
     *
     * A missing variant is converted once per stored file content: a conversion may fail or even end the request
     * (e.g. by the time or memory limit), and must not be repeated by every request that shows the file. A marker
     * variant with the time of the attempt is written before converting and kept if the conversion fails; a new file
     * content removes it together with all other variants. After a day the conversion is attempted again, so a
     * failure for a passing reason (a restart, a limit raised later, an external tool fixed) does not last.
     *
     * @return string the filename of converted file
     */
    public function getFilename()
    {
        $fileName = $this->getId();

        if (!$this->file->store->has($fileName)) {
            $attemptFileName = $fileName . self::ATTEMPT_SUFFIX;

            if (!$this->hasRecentAttempt($attemptFileName)) {
                $this->file->store->setContent((string)time(), $attemptFileName);
                $this->convert($fileName);

                if ($this->file->store->has($fileName)) {
                    $this->file->store->delete($attemptFileName);
                }
            }
        }

        return $fileName;
    }

    /**
     * @param string $attemptFileName the marker variant of a conversion
     * @return bool whether the conversion was attempted less than a day ago
     */
    private function hasRecentAttempt(string $attemptFileName): bool
    {
        if (!$this->file->store->has($attemptFileName)) {
            return false;
        }

        // The marker holds the time of the attempt; an empty or unreadable one counts as old
        return (int)$this->file->store->getContent($attemptFileName) > time() - self::ATTEMPT_RETRY_AFTER;
    }

    /**
     * Returns the ID of the converted file variant.
     * The default implementation creates a unique value from the `options` array value.
     *
     * @return string the id
     * @since 1.7
     */
    public function getId()
    {
        return 'v' . sprintf('%x', crc32(static::class . http_build_query($this->options)));
    }

    /**
     * Returns the url to the converted file
     *
     * @return string
     */
    public function getUrl()
    {
        return $this->file == null ? '' : $this->file->getUrl($this->getFilename());
    }

    /**
     * Sets file for the converter
     *
     * @return bool returns false if file cannot be converted
     */
    public function applyFile(File $file)
    {
        $this->file = $file;
        return (bool) $this->canConvert($file);
    }

}
