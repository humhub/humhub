<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\tests\codeception\unit\notifications;

use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\components\NotificationCategory;
use humhub\modules\notification\targets\WebTarget;

/**
 * A notification of a module's own category that appears in the web list only, like an order confirmation whose mail
 * the module sends itself.
 */
final class TestUndeliveredNotification extends BaseNotification
{
    use TestPriorityTrait;

    public static function category(): NotificationCategory
    {
        return new NotificationCategory('example-orders', 'Orders', 'Your orders', switchable: false, sortOrder: 50);
    }

    public static function deliversThrough(string $targetId): bool
    {
        return $targetId === WebTarget::ID;
    }

    protected function getMessage(array $params): string
    {
        return 'Your order was paid';
    }
}
