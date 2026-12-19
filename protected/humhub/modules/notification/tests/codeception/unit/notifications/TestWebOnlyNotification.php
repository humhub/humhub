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
use humhub\modules\notification\targets\MailTarget;
use humhub\modules\notification\targets\MobileTarget;

/**
 * A notification that appears in the web list only: the core leaves out the mail and the push.
 */
final class TestWebOnlyNotification extends BaseNotification
{
    use TestPriorityTrait;

    public static function category(): NotificationCategory
    {
        return new NotificationCategory('example-web-only', 'Web only', 'Shown in the web list only');
    }

    public static function excludedChannels(): array
    {
        return [MailTarget::ID, MobileTarget::ID];
    }

    protected function getMessage(array $params): string
    {
        return 'Something happened';
    }
}
