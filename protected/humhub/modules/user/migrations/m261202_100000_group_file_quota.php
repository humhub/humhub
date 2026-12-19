<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

use humhub\components\Migration;

/**
 * Adds `group.file_quota`, the file storage of each member in MB, 0 = unlimited (see docs/develop/concept-file-quota.md)
 */
class m261202_100000_group_file_quota extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $this->safeAddColumn('group', 'file_quota', $this->integer()->unsigned()->notNull()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $this->safeDropColumn('group', 'file_quota');
    }
}
