<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\events;

use humhub\modules\file\models\File;
use yii\base\Event;

/**
 * A variant of a file was stored or deleted through {@see \humhub\modules\file\libs\FileVariants}
 *
 * @since 1.20
 */
class FileVariantEvent extends Event
{
    public File $file;

    /**
     * @var string the name of the variant
     */
    public string $variant;
}
