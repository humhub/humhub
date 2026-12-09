<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\models\forms;

use Yii;
use yii\base\Model;
use yii\web\HttpException;
use humhub\modules\user\models\User;
use humhub\modules\user\models\Group;

/**
 * Description of UserGroupForm
 *
 * @author buddha
 */
class AddGroupMemberForm extends Model
{
    /**
     * GroupId selection array of the form.
     * @var array
     */
    public $userGuids;

    /**
     * User model object
     * @var int
     */
    public $groupId;

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['userGuids', 'groupId'], 'required'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels(): array
    {
        return [
            'userGuids' => 'Add Members',
        ];
    }

    /**
     * Aligns the given group selection with the db
     * @return bool
     * @throws HttpException
     */
    public function save()
    {
        $group = $this->getGroup();

        if (!$group) {
            throw new HttpException(404, Yii::t('AdminModule.user', 'Group not found!'));
        }

        // Ensure the current user is allowed to manage this specific group
        if (!$group->canManage()) {
            throw new HttpException(403, 'No permission to manage this group.');
        }

        // Enabled users only, e.g. a pending registration must not get into a group whose managers may approve it
        $users = User::find()->active()->andWhere(['user.guid' => $this->userGuids])->all();
        foreach ($users as $user) {
            $group->addUser($user);
        }

        return true;
    }

    public function getGroup()
    {
        return Group::findOne(['id' => $this->groupId]);
    }
}
