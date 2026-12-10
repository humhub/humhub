<?php

use yii\db\Migration;

/**
 * Class m210721_055137_content_locked_comments
 */
class m210721_055137_content_locked_comments extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $this->addColumn('content', 'locked_comments', $this->boolean()->defaultValue(false)->after('archived'));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $this->dropColumn('content', 'locked_comments');
    }

}
