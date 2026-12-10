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
 * A notification whose mails a module sends itself and keeps always on: the mail channel is fixed in
 * its category, and the core mail channel leaves it out.
 */
final class TestFixedOwnMailNotification extends BaseNotification
{
    use TestPriorityTrait;

    public static function category(): NotificationCategory
    {
        return new NotificationCategory(
            'example-fixed-own-mail',
            'Fixed own mail',
            fixedChannels: [MailTarget::ID],
        );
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
