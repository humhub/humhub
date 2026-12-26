<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\dav\tests\codeception\_support;

use humhub\modules\dav\components\LockableFile;
use Sabre\DAV\FS\File;

/**
 * A file of a [[TestDirectory]].
 */
class TestFile extends File implements LockableFile
{
    public function canLock(): bool
    {
        return !str_starts_with($this->getName(), 'readonly');
    }
}
