<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\components;

use humhub\modules\user\models\User;
use Yii;
use yii\validators\Validator;

/**
 * Refuses a username that starts with {@see User::DELETED_USERNAME_PREFIX}, in any letter case: a deleted user is
 * renamed to `deleted-<id>` ({@see User::softDelete()}), so such a name must not be taken before.
 *
 * Validate only a new or changed username with it: a user who already has such a name keeps it.
 *
 * @since 1.20
 */
class ReservedUsernameValidator extends Validator
{
    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();

        $this->message ??= Yii::t('UserModule.base', 'Usernames starting with "{prefix}" are reserved.');
    }

    /**
     * @return bool whether the username starts with the prefix of deleted users, in any letter case
     */
    public static function isReserved(string $username): bool
    {
        return stripos($username, User::DELETED_USERNAME_PREFIX) === 0;
    }

    /**
     * @inheritdoc
     */
    protected function validateValue($value)
    {
        return static::isReserved((string)$value)
            ? [$this->message, ['prefix' => User::DELETED_USERNAME_PREFIX]]
            : null;
    }
}
