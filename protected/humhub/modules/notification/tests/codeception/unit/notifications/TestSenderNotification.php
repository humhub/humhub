<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\tests\codeception\unit\notifications;

use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\components\NotificationCategory;
use humhub\modules\notification\components\NotificationContext;
use yii\mail\MessageInterface;

/**
 * Sends its mails from a sender of its own; standalone unless a test sets {@see $standalone}.
 * Records the contexts its hook is called with.
 */
final class TestSenderNotification extends BaseNotification
{
    public static bool $standalone = true;

    /**
     * @var NotificationContext[]
     */
    public static array $contexts = [];

    public static function category(): NotificationCategory
    {
        return NotificationCategory::direct();
    }

    public static function standalone(): bool
    {
        return self::$standalone;
    }

    public function beforeMailSend(MessageInterface $message, NotificationContext $context): void
    {
        self::$contexts[] = $context;
        $message->setFrom(['support@example.com' => 'Support']);
        $message->setReplyTo(['support@example.com' => 'Support']);
    }

    public static function reset(): void
    {
        self::$standalone = true;
        self::$contexts = [];
    }

    protected function getMessage(array $params): string
    {
        return "{$params['displayName']} answered your ticket";
    }
}
