<?php


use humhub\modules\comment\activities\NewCommentActivity;
use humhub\modules\content\activities\ContentCreatedActivity;
use humhub\modules\like\activities\LikeActivity;
use humhub\modules\space\activities\MemberAddedActivity;
use humhub\modules\space\activities\MemberRemovedActivity;
use humhub\modules\space\activities\SpaceCreatedActivity;
use humhub\modules\user\activities\FollowActivity;
use yii\db\Migration;

class m150714_093525_activity extends Migration
{
    public function up(): void
    {
        $this->dropColumn('activity', 'created_by');
        $this->dropColumn('activity', 'created_at');
        $this->dropColumn('activity', 'updated_by');
        $this->dropColumn('activity', 'updated_at');

        $this->update('activity', ['module' => 'comment'], ['class' => NewCommentActivity::class]);
        $this->update('activity', ['module' => 'content'], ['class' => ContentCreatedActivity::class]);
        $this->update('activity', ['module' => 'like'], ['class' => LikeActivity::class]);
        $this->update('activity', ['module' => 'space'], ['class' => SpaceCreatedActivity::class]);
        $this->update('activity', ['module' => 'space'], ['class' => MemberAddedActivity::class]);
        $this->update('activity', ['module' => 'space'], ['class' => MemberRemovedActivity::class]);
        $this->update('activity', ['module' => 'user'], ['class' => FollowActivity::class]);
    }

    public function down()
    {
        echo "m150714_093525_activity cannot be reverted.\n";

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
