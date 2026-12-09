<?php


use yii\db\Migration;

class m141022_094635_addDefaults extends Migration
{
    public function up(): void
    {
        $this->insert('setting', ['name' => 'defaultVisibility', 'module_id' => 'space', 'value' => '1']);
        $this->insert('setting', ['name' => 'defaultJoinPolicy', 'module_id' => 'space', 'value' => '1']);
    }

    public function down()
    {
        echo "m141022_094635_addDefaults does not support migration down.\n";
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
