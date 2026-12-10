<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2023 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\widgets;

use humhub\widgets\BaseStack;

/**
 * UserInfoWidget is displayed above the notification settings for users.
 * It allows additional modules to add additional information (e.g. checks for push notifications).
 *
 * @since 1.14
 */
class UserInfoWidget extends BaseStack
{
}
