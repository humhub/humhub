<?php


use humhub\components\Migration;
use humhub\modules\user\models\fieldtype\Birthday;
use humhub\modules\user\models\fieldtype\DateTime;
use humhub\modules\user\models\fieldtype\Number;
use humhub\modules\user\models\fieldtype\Select;
use humhub\modules\user\models\fieldtype\Text;
use humhub\modules\user\models\fieldtype\TextArea;
use humhub\modules\user\models\User;

class m150704_005504_namespace extends Migration
{
    public function up(): void
    {

        $this->update('profile_field', ['field_type_class' => Text::class], ['field_type_class' => 'ProfileFieldTypeText']);
        $this->update('profile_field', ['field_type_class' => Birthday::class], ['field_type_class' => 'ProfileFieldTypeBirthday']);
        $this->update('profile_field', ['field_type_class' => DateTime::class], ['field_type_class' => 'ProfileFieldTypeDateTime']);
        $this->update('profile_field', ['field_type_class' => Number::class], ['field_type_class' => 'ProfileFieldTypeNumber']);
        $this->update('profile_field', ['field_type_class' => Select::class], ['field_type_class' => 'ProfileFieldTypeSelect']);
        $this->update('profile_field', ['field_type_class' => TextArea::class], ['field_type_class' => 'ProfileFieldTypeTextArea']);

        $this->renameClass('User', User::class);
        $this->renameClass('UserFollow', User::class);
    }

    public function down()
    {
        echo "m150704_005504_namespace cannot be reverted.\n";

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
