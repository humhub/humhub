<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\notifications;

use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\components\MessageParam;
use humhub\modules\notification\components\NotificationCategory;
use humhub\modules\notification\components\NotificationPriority;
use humhub\modules\user\models\Group;
use Yii;
use yii\helpers\Url;

/**
 * Notifies a user that they were removed from a group. The source is the {@see Group}, the originator
 * the user who changed the membership - none when it was changed by the system.
 *
 * Since 1.20 on the record-bound {@see BaseNotification}.
 *
 * @since 1.3
 */
final class ExcludeGroupNotification extends BaseNotification
{
    /**
     * @inheritdoc
     */
    public static function category(): NotificationCategory
    {
        return NotificationCategory::direct();
    }

    /**
     * @inheritdoc
     */
    public static function priority(): NotificationPriority
    {
        return NotificationPriority::Normal;
    }

    /**
     * The people browser.
     *
     * @inheritdoc
     */
    public function getUrl(bool $scheme = false): ?string
    {
        return Url::to(['/user/people'], $scheme);
    }

    /**
     * @inheritdoc
     */
    protected function getMessage(array $params): string
    {
        if (!$this->originator instanceof \humhub\modules\user\models\User) {
            return Yii::t('AdminModule.notification', 'You were removed from the group {groupName}', $params);
        }

        return Yii::t('AdminModule.notification', '{displayName} removed you from group {groupName}', $params);
    }

    /**
     * @inheritdoc
     */
    protected function getRedactedMessage(array $params): ?string
    {
        if (!$this->originator instanceof \humhub\modules\user\models\User) {
            return Yii::t('AdminModule.notification', 'You were removed from a group.', $params);
        }

        return Yii::t('AdminModule.notification', '{displayName} removed you from a group.', $params);
    }

    /**
     * @inheritdoc
     */
    protected function getMessageParams(): array
    {
        return ['groupName' => MessageParam::emphasis($this->getGroupName())];
    }

    private function getGroupName(): string
    {
        return $this->sourceRecord instanceof Group ? (string)$this->sourceRecord->name : '';
    }
}
