<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\widgets;

use humhub\modules\admin\components\ApprovalTable;
use humhub\modules\admin\models\forms\ApproveUserForm;
use humhub\modules\user\models\User;
use humhub\modules\user\serializers\UserSerializer;
use humhub\widgets\DataTableRecordDetail;
use Yii;

/**
 * The detail of a registration awaiting approval: every profile field asked at the
 * registration, who invited the user and the messages they sent (their groups are a column).
 *
 * One section, `'registration'`. Facts are keyed `profile.<internal name>` for the profile fields
 * (e.g. `'profile.firstname'`), then `'invitedBy'` and `'messagesSent'`, left out while their
 * columns are shown (a profile field's column: {@see ApprovalTable::profileColumnKey()}). The e-mail address is the table's subtitle: not repeated.
 *
 * @since 1.20
 */
class ApprovalDetail extends DataTableRecordDetail
{
    public User $user;

    /**
     * @inheritdoc
     */
    public function init()
    {
        $this->sections = ['registration' => Yii::t('AdminModule.user', 'Registration')];
        $this->facts = [];
        foreach (ApprovalTable::registrationFields() as $field) {
            $this->facts['profile.' . $field->internal_name] = [
                'label' => Yii::t($field->getTranslationCategory(), $field->title),
                'value' => UserSerializer::plainValue($field, $this->user),
                'column' => ApprovalTable::profileColumnKey($field),
            ];
        }
        $this->facts['invitedBy'] = ['label' => Yii::t('AdminModule.user', 'Invited by'), 'value' => $this->user->originator?->displayName];
        $this->facts['messagesSent'] = ['label' => Yii::t('AdminModule.user', 'Messages sent'), 'value' => (string)ApproveUserForm::getNumberMessageSent($this->user->id), 'column' => 'messages'];

        parent::init();
    }
}
