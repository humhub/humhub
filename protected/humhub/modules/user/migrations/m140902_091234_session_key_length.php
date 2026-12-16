<?php

use humhub\components\Migration;

class m140902_091234_session_key_length extends Migration
{
    public function up(): void
    {
        $this->safeAlterColumn('user_http_session', 'id', 'char(64) NOT NULL');
    }

    public function down(): bool
    {
        echo "m140902_091234_session_key_length does not support migration down.\n";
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
