<?php


use humhub\modules\comment\activities\NewCommentActivity;
use humhub\modules\content\activities\ContentCreatedActivity;
use humhub\modules\like\activities\LikeActivity;
use humhub\modules\space\activities\MemberAddedActivity;
use humhub\modules\space\activities\MemberRemovedActivity;
use humhub\modules\space\activities\SpaceCreatedActivity;
use humhub\modules\user\activities\FollowActivity;
use yii\db\Migration;

class m150703_024635_activityTypes extends Migration
{
    public function up(): void
    {
        /**
         * Update Core Activity Types
         */
        $this->update('activity', ['class' => SpaceCreatedActivity::class, 'module' => 'space'], ['class' => 'ActivitySpaceCreated']);
        $this->update('activity', ['class' => MemberAddedActivity::class, 'module' => 'space'], ['class' => 'ActivitySpaceMemberAdded']);
        $this->update('activity', ['class' => MemberRemovedActivity::class, 'module' => 'space'], ['class' => 'ActivitySpaceMemberRemoved']);

        $this->update('activity', ['class' => LikeActivity::class, 'module' => 'like'], ['class' => 'Like']);

        $this->update('activity', ['class' => ContentCreatedActivity::class], ['class' => 'PostCreated']);
        $this->update('activity', ['class' => NewCommentActivity::class], ['class' => 'CommentCreated']);
        $this->update('activity', ['class' => FollowActivity::class], ['class' => 'ActivityUserFollowsUser']);
    }

    public function down()
    {
        echo "m150703_024635_activityTypes cannot be reverted.\n";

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
