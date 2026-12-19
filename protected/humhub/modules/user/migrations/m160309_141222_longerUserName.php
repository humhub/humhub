<?php

use humhub\components\Migration;

class m160309_141222_longerUserName extends Migration
{
    public function up(): void
    {
        $this->safeAlterColumn('user', 'username', 'VARCHAR(50)');
    }

    public function down(): bool
    {
        echo "m160309_141222_longerUserName cannot be reverted.\n";

        return false;
    }

    /*
    // Use safeUp/safeDown to run migration code within a transaction
    public function safeUp()
    {
    }

    public function safeDown()
    {
    }
    */
}
