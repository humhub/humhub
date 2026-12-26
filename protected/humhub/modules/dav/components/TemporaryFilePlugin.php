<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\dav\components;

use Sabre\DAV\Exception\Forbidden;
use Sabre\DAV\ICollection;
use Sabre\DAV\TemporaryFileFilterPlugin;
use Sabre\HTTP\RequestInterface;
use Sabre\HTTP\ResponseInterface;
use yii\helpers\FileHelper;

/**
 * Keeps the files clients write for themselves away from the modules: Finder's `._*` and
 * `.DS_Store`, Windows' `desktop.ini` and `Thumbs.db`, editor swap files, and in addition the
 * owner files of Microsoft Office (`~$*`) and the lock files of LibreOffice (`.~lock.*#`).
 * They are kept in a folder of the user for a while (see `Module::$tempFileLifetime`), so
 * the client finds them again, and never become content.
 *
 * The folder is per user: the path of such a file names a space, not a user, and Sabre names
 * the file after its path.
 *
 * No module checks these files, so their size is limited here, per file and per user.
 *
 * @since 1.20
 */
class TemporaryFilePlugin extends TemporaryFileFilterPlugin
{
    /**
     * What a file takes at least, so that many tiny ones count too.
     */
    private const BLOCK_SIZE = 4096;

    /**
     * @param int $maxFileSize the most bytes of a file
     * @param int $maxTotalSize the most bytes of all files in the folder; the oldest give way
     */
    public function __construct(string $dataDir, private readonly int $maxFileSize, private readonly int $maxTotalSize)
    {
        FileHelper::createDirectory($dataDir);
        parent::__construct($dataDir);

        $this->temporaryFilePatterns[] = '/^~\$/';
        $this->temporaryFilePatterns[] = '/^\.~lock\..*#$/';
    }

    /**
     * Whether the path names a file kept here instead of in the mount.
     */
    public function isTemporary(string $path): bool
    {
        return $this->isTempFile($path) !== false;
    }

    /**
     * @inheritdoc
     */
    public function httpPut(RequestInterface $request, ResponseInterface $hR, $tempLocation)
    {
        // Sabre stores the body of the server's request
        $this->server->httpRequest->setBody($this->limit($request->getBodyAsStream(), $tempLocation));

        return parent::httpPut($request, $hR, $tempLocation);
    }

    /**
     * @inheritdoc
     */
    public function beforeCreateFile($uri, $data, ICollection $parent, $modified)
    {
        $tempLocation = $this->isTempFile($uri);
        if ($tempLocation !== false && is_resource($data)) {
            $data = $this->limit($data, $tempLocation);
        }

        return parent::beforeCreateFile($uri, $data, $parent, $modified);
    }

    /**
     * Reads no more than allowed, and makes room for it.
     *
     * @param resource $data
     * @return resource
     * @throws Forbidden when the file is too large
     */
    private function limit($data, string $tempLocation)
    {
        $body = fopen('php://temp', 'r+b');
        $size = (int)stream_copy_to_stream($data, $body, $this->maxFileSize + 1);
        if ($size > $this->maxFileSize) {
            throw new Forbidden('The temporary file is too large.');
        }
        rewind($body);

        $this->makeRoom($size, $tempLocation);

        return $body;
    }

    /**
     * Removes the oldest files until one of this size fits.
     */
    private function makeRoom(int $size, string $tempLocation): void
    {
        $sizes = [];
        $times = [];
        foreach (glob($this->getDataDir() . '/*.tempfile') ?: [] as $file) {
            // Another request may have removed it by now
            $stat = $file === $tempLocation ? false : @stat($file);
            if ($stat !== false) {
                $sizes[$file] = max($stat['size'], self::BLOCK_SIZE);
                $times[$file] = $stat['mtime'];
            }
        }

        $total = array_sum($sizes) + max($size, self::BLOCK_SIZE);
        asort($times);
        foreach (array_keys($times) as $file) {
            if ($total <= $this->maxTotalSize) {
                return;
            }
            @unlink($file);
            $total -= $sizes[$file];
        }
    }
}
