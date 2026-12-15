<?php

use humhub\components\Migration;

class m170123_125622_pinned extends Migration
{
    public function up(): void
    {
        $this->safeRenameColumn('content', 'sticked', 'pinned');
    }

    public function down(): void
    {
        $this->safeRenameColumn('content', 'pinned', 'sticked');
    }
}
