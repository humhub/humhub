<?php

use humhub\components\Migration;

/**
 * Class m210310_103412_fix_hash
 */
class m210310_103412_fix_hash extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $this->update('file', ['hash_sha1' => null]);
        $this->safeAlterColumn('file', 'hash_sha1', $this->string(40)->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m210310_103412_fix_hash cannot be reverted.\n";

        return false;
    }
}
