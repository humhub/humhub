<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\tests\codeception\unit\notifications;

use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\components\NotificationCategory;
use humhub\modules\notification\targets\MobileTarget;
use humhub\modules\notification\targets\WebTarget;

/**
 * A notification of a module's category that is always on in the web list and by mobile, the e-mail switchable.
 */
final class TestFixedChannelsNotification extends BaseNotification
{
    public static function category(): NotificationCategory
    {
        return new NotificationCategory(
            'example-announcements',
            'Announcements',
            fixedChannels: [WebTarget::ID, MobileTarget::ID],
        );
    }

    protected function getMessage(array $params): string
    {
        return "{$params['displayName']} announced something";
    }
}
