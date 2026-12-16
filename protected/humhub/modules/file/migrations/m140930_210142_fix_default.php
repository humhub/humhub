<?php


use humhub\components\Migration;

class m140930_210142_fix_default extends Migration
{
    public function up(): void
    {
        $this->safeAlterColumn('file', 'object_model', "varchar(100) DEFAULT ''");
        $this->safeAlterColumn('file', 'object_id', "varchar(100) DEFAULT ''");
    }

    public function down(): bool
    {
        echo "m140930_210142_fix_default does not support migration down.\n";
        return false;
    }

    /*
      // Use safeUp/safeDown to do migration with transaction
      public function safeUp()
      {
      }

      public function safeDown()
      {
      }
     */
}
