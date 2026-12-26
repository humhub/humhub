<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\dav\components;

use Sabre\DAV\IFile;

/**
 * A file of a mount that clients can lock while they write it. A file without this interface
 * cannot be locked, and Finder and Microsoft Office then do not change it.
 *
 * @since 1.20
 */
interface LockableFile extends IFile
{
    /**
     * Whether the current user may lock the file: the same rule as for `put()`. A lock keeps
     * everybody else from changing the file.
     */
    public function canLock(): bool;
}
