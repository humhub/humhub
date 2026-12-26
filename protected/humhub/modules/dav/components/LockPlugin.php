<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\dav\components;

use Sabre\DAV\Exception\Forbidden;
use Sabre\DAV\Exception\NotFound;
use Sabre\DAV\Locks\Plugin;
use Sabre\HTTP\RequestInterface;
use Sabre\HTTP\ResponseInterface;

/**
 * Locks for those who may change a file: Sabre itself asks nobody, and a lock keeps every other
 * user from writing. Folders cannot be locked, since a lock on one covers all below it.
 *
 * A path without a node is left to Sabre: a `LOCK` there creates the file, which the
 * collection of the module allows or refuses.
 *
 * @since 1.20
 */
class LockPlugin extends Plugin
{
    /**
     * @inheritdoc
     */
    public function httpLock(RequestInterface $request, ResponseInterface $response)
    {
        $this->assertCanLock($request->getPath());

        return parent::httpLock($request, $response);
    }

    /**
     * @inheritdoc
     */
    public function httpUnlock(RequestInterface $request, ResponseInterface $response)
    {
        $this->assertCanLock($request->getPath());

        return parent::httpUnlock($request, $response);
    }

    /**
     * @throws Forbidden
     */
    private function assertCanLock(string $path): void
    {
        try {
            $node = $this->server->tree->getNodeForPath($path);
        } catch (NotFound) {
            return;
        }

        if (!$node instanceof LockableFile || !$node->canLock()) {
            throw new Forbidden('Only a file you may change can be locked.');
        }
    }
}
