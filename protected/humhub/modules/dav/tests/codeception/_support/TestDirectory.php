<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\dav\tests\codeception\_support;

use Sabre\DAV\Exception\NotFound;
use Sabre\DAV\FS\Directory;

/**
 * A folder of the disk as a mount. The current user may change its files, except those whose
 * name starts with `readonly`.
 */
class TestDirectory extends Directory
{
    public function getChild($name)
    {
        $path = $this->path . '/' . $name;
        if (!file_exists($path)) {
            throw new NotFound('No such file: ' . $name);
        }

        return is_dir($path) ? new self($path) : new TestFile($path);
    }
}
