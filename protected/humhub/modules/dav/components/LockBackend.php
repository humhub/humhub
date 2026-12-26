<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\dav\components;

use Sabre\DAV\Locks\Backend\PDO;
use Sabre\DAV\Locks\LockInfo;
use yii\db\Connection;

/**
 * The locks of all users in the table `dav_lock`, shared by every node of a cluster.
 * Sabre gives a lock 30 minutes; the daily cleanup removes the expired ones.
 *
 * The clients' own files are kept per user ([[TemporaryFilePlugin]]), and so are their locks:
 * the path is stored below `~<user id>/`, which no mount can be named.
 *
 * @since 1.20
 */
class LockBackend extends PDO
{
    public const TABLE = '{{%dav_lock}}';

    public function __construct(
        Connection $db,
        private readonly TemporaryFilePlugin $temporaryFiles,
        private readonly int $userId,
    ) {
        parent::__construct($db->getMasterPdo());
        $this->tableName = $db->getSchema()->getRawTableName(self::TABLE);
    }

    /**
     * @inheritdoc
     */
    public function getLocks($uri, $returnChildLocks)
    {
        $locks = parent::getLocks($this->storedUri($uri), $returnChildLocks);
        foreach ($locks as $lock) {
            if ($lock->uri === $this->storedUri($uri)) {
                $lock->uri = $uri;
            }
        }

        return $locks;
    }

    /**
     * @inheritdoc
     */
    public function lock($uri, LockInfo $lockInfo)
    {
        $result = parent::lock($this->storedUri($uri), $lockInfo);
        // The response names the path of the client
        $lockInfo->uri = $uri;

        return $result;
    }

    /**
     * @inheritdoc
     */
    public function unlock($uri, LockInfo $lockInfo)
    {
        return parent::unlock($this->storedUri($uri), $lockInfo);
    }

    private function storedUri(string $uri): string
    {
        return $this->temporaryFiles->isTemporary($uri) ? '~' . $this->userId . '/' . $uri : $uri;
    }
}
