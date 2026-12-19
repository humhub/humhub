<?php

use humhub\components\Migration;

/**
 * The groups whose members may use a client; null: every user.
 */
class m261201_120000_client_group_ids extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $this->safeAddColumn('oauth_client', 'group_ids', $this->text()->null()->after('scopes'));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $this->safeDropColumn('oauth_client', 'group_ids');
    }
}
