<?php

use humhub\components\Migration;

class m231024_062218_content_was_published extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $this->safeAddColumn(
            'content',
            'was_published',
            $this->boolean()->defaultValue(false)->notNull()->after('state'),
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $this->safeDropColumn('content', 'was_published');
    }
}
