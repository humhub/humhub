<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.org/licences
 */

use humhub\components\Migration;

class m140704_080659_installationid extends Migration
{
    public function up(): void
    {
        if (!$this->isInitialInstallation()) {
            $this->insert('setting', [
                'name' => 'installationId',
                'value' => md5(uniqid('', true)),
                'module_id' => 'admin',
            ]);
        }
    }

    public function down(): bool
    {
        echo "m140704_080659_installationid does not support migration down.\n";

        return false;
    }
}
