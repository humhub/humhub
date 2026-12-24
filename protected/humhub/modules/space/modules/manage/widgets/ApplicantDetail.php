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
use humhub\modules\user\serializers\UserSerializer;
use humhub\widgets\DataTableRecordDetail;
use Yii;

/**
 * The detail of a request to join a Space: the whole message (section "Request", unless the
 * table shows its column), the profile fields of the People card but the table's subtitle
 * (section "Profile"), then the applicant's groups (only those shown as filter in People, unless
 * the viewer may manage users or groups).
 *
 * Sections are keyed `'request'` and `'profile'`. Facts are keyed `'message'`, then
 * `profile.<internal name>` for the profile fields; the list `'groups'`.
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
        $this->sections = [
            'request' => Yii::t('SpaceModule.manage', 'Request'),
            'profile' => Yii::t('SpaceModule.manage', 'Profile'),
        ];
        $profile = array_map(static fn(array $fact): array => $fact + ['section' => 'profile'], UserSerializer::cardFacts($user, false));
        $this->facts = array_merge(
            ['message' => ['label' => Yii::t('SpaceModule.manage', 'Message'), 'value' => (string)$this->membership->request_message, 'wide' => true, 'section' => 'request']],
            $profile,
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
}
