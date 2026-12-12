<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\tests\codeception\unit\notifications;

use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\components\NotificationAttachment;
use humhub\modules\notification\components\NotificationCategory;
use humhub\modules\notification\components\NotificationContext;

final class TestAttachmentNotification extends BaseNotification
{
    public const ICS_CONTENT = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//HumHub//Test//EN\r\nEND:VCALENDAR\r\n";

    public static array $contexts = [];

    public static bool $multiple = false;

    public static bool $standalone = false;

    public static function category(): NotificationCategory
    {
        return NotificationCategory::direct();
    }

    public static function standalone(): bool
    {
        return self::$standalone;
    }

    public function getAttachments(NotificationContext $context): array
    {
        self::$contexts[] = $context;

        $attachments = [
            NotificationAttachment::content(
                self::ICS_CONTENT,
                'event.ics',
                'text/calendar',
            ),
        ];

        if (self::$multiple) {
            $attachments[] = NotificationAttachment::content(
                'Additional information',
                'details.txt',
                'text/plain',
            );
        }

        return $attachments;
    }

    public static function reset(): void
    {
        self::$contexts = [];
        self::$multiple = false;
        self::$standalone = false;
    }

    protected function getMessage(array $params): string
    {
        return "{$params['displayName']} sent you an event";
    }
}
