<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\components\Migration;

/**
 * Widens `user.username` to 100 characters, so `maximumUsernameLength` of the user module can be raised up to 100
 */
class m261215_100000_user_username_length extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $this->safeAlterColumn('user', 'username', $this->string(100));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m261215_100000_user_username_length cannot be reverted.\n";

        return false;
    }
}
