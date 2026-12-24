<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\marketplace\jobs;

use humhub\modules\marketplace\services\MarketplaceService;
use humhub\modules\queue\ActiveJob;

class RefreshPendingModuleUpdateCountJob extends ActiveJob
{
    /**
     * @inheritdoc
     */
    public function run(): void
    {
        (new MarketplaceService())->refreshPendingModuleUpdateCount();
    }
}
