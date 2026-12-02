<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\tests\codeception\unit\notifications;

use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\components\NotificationCategory;
use yii\mail\MessageInterface;

/**
 * Sends its mails from a sender of its own
 */
final class TestSenderNotification extends BaseNotification
{
    public static function category(): NotificationCategory
    {
        return NotificationCategory::direct();
    }

    public function beforeMailSend(MessageInterface $message): void
    {
        $message->setFrom(['support@example.com' => 'Support']);
    }

    protected function getMessage(array $params): string
    {
        return "{$params['displayName']} answered your ticket";
    }
}
