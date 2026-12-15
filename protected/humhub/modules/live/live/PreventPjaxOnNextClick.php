<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\live\live;

use humhub\modules\live\components\LiveEvent;

/**
 * Live event for theme changing
 *
 * @since 1.17.4
 */
class PreventPjaxOnNextClick extends LiveEvent
{
    public ?string $reason = null;
}
