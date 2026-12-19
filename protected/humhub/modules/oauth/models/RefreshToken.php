<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\models;

use humhub\components\ActiveRecord;
use yii\db\ActiveQuery;

/**
 * An issued refresh token.
 *
 * @property string $id
 * @property int $grant_id
 * @property int $expires_at
 * @property int $is_revoked
 * @property string|null $access_token_id
 * @property int $openid whether the sign-in had the scope `openid`: the refresh returns an ID token
 * @property int|null $auth_time when the user authenticated for the sign-in
 *
 * @property-read Grant $grant
 *
 * @since 1.20
 */
class RefreshToken extends ActiveRecord
{
    public static function tableName()
    {
        return 'oauth_refresh_token';
    }

    public function getGrant(): ActiveQuery
    {
        return $this->hasOne(Grant::class, ['id' => 'grant_id']);
    }
}
