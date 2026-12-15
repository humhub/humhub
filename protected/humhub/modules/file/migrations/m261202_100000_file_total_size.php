<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

use humhub\components\Migration;
use yii\db\Expression;

/**
 * Adds `file.total_size`, the bytes of a file with all its variants (see the file quota, docs/develop/concept-file-quota.md).
 * Existing files start with their content's size.
 */
class m261202_100000_file_total_size extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $this->safeAddColumn('file', 'total_size', $this->bigInteger()->unsigned()->notNull()->defaultValue(0)->after('size'));

        // `size` is a string column: only numeric values are taken over
        $this->update('file', ['total_size' => new Expression('[[size]]')], ['REGEXP', 'size', '^[0-9]+$']);

        $this->safeCreateIndex('idx_file_created_by_total_size', 'file', ['created_by', 'total_size']);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $this->safeDropIndex('idx_file_created_by_total_size', 'file');
        $this->safeDropColumn('file', 'total_size');
    }
}
