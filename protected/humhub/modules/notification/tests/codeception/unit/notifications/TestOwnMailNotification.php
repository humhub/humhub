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

/**
 * A notification whose mails a module sends itself: the core mail channel leaves it out.
 */
final class TestOwnMailNotification extends BaseNotification
{
    use TestPriorityTrait;

    public static function category(): NotificationCategory
    {
        return new NotificationCategory('example-own-mail', 'Own mail', 'Mails sent by the module');
    }

    public static function excludedChannels(): array
    {
        return [MailTarget::ID];
    }

    protected function getMessage(array $params): string
    {
        return "{$params['displayName']} sent something";
    }
}
