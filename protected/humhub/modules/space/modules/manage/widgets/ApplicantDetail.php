<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space\modules\manage\widgets;

use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\space\models\Membership;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use humhub\modules\user\serializers\UserSerializer;
use humhub\widgets\DataTableRecordDetail;
use Yii;

/**
 * The detail of a request to join a Space: the whole message, the profile fields of the
 * People card, then the applicant's groups (only those shown as filter in People, unless the
 * viewer may manage users or groups).
 *
 * Facts are keyed `'message'`, then the table's subtitle (`profile.<internal name>` of the field under the
 * name, or `'email'`), then `profile.<internal name>` for the other profile fields; the list `'groups'`.
 *
 * @since 1.20
 */
class ApplicantDetail extends DataTableRecordDetail
{
    public Membership $membership;

    /**
     * @inheritdoc
     */
    public function init()
    {
        $user = $this->membership->user;
        $this->facts = array_merge(
            ['message' => ['label' => Yii::t('SpaceModule.manage', 'Message'), 'value' => (string)$this->membership->request_message, 'wide' => true]],
            $this->subtitleFact($user),
            UserSerializer::cardFacts($user, false),
        );

        $groups = $user->getGroups()->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
        if (!Yii::$app->user->isAdmin() && !Yii::$app->user->can([ManageUsers::class, ManageGroups::class])) {
            $groups->andWhere(['show_at_directory' => 1]);
        }
        $this->lists = ['groups' => [
            'title' => Yii::t('SpaceModule.manage', 'Groups'),
            'items' => array_map(static fn(Group $group): array => ['label' => $group->name], $groups->all()),
            'empty' => Yii::t('SpaceModule.manage', 'No group'),
        ]];
        $this->recordUrl ??= $user->getUrl();
        $this->recordLabel = $this->recordLabel ?: Yii::t('SpaceModule.manage', 'Open profile');

        parent::init();
    }

    /**
     * The table's subtitle (the field under the name, else the e-mail address, `SpaceMemberTable::nameCell()`), which
     * may be cut off there: the keyboard reads it in full here
     */
    private function subtitleFact(User $user): array
    {
        $field = UserSerializer::cardFields()['title'];
        if ($field === null || (string)$user->displayNameSub === '') {
            return ['email' => ['label' => $user->getAttributeLabel('email'), 'value' => (string)$user->email]];
        }

        return ['profile.' . $field->internal_name => [
            'label' => Yii::t($field->getTranslationCategory(), $field->title),
            'value' => (string)$user->displayNameSub,
        ]];
    }
}
