<?php

namespace humhub\modules\user\models;

use humhub\modules\user\helpers\AuthHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "user_auth".
 *
 * @property int $id
 * @property int $user_id
 * @property string $source
 * @property string $source_id
 *
 * @property User $user
 */
class Auth extends ActiveRecord
{
    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'user_auth';
    }

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['user_id', 'source', 'source_id'], 'required'],
            [['user_id'], 'integer'],
            [['source', 'source_id'], 'string', 'max' => 255],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'source' => 'Source',
            'source_id' => 'Source ID',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Finds the record of an external identity: the ID of the auth client (`source`) and
     * the ID the auth client reports for the user (`source_id`).
     *
     * Records whose `source_id` the database collation only treats as equal, e.g. `müller`
     * for `muller`, are ignored, see {@see AuthHelper::isSameIdentifier()}.
     *
     * @since 1.19.6
     */
    public static function findBySourceId(string $source, string $sourceId): ?self
    {
        foreach (self::find()->where(['source' => $source, 'source_id' => $sourceId])->all() as $auth) {
            if (AuthHelper::isSameIdentifier($auth->source_id, $sourceId)) {
                return $auth;
            }
        }

        return null;
    }
}
