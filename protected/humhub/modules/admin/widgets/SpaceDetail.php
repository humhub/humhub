<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\widgets;

use humhub\modules\content\models\Content;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\GroupSpace;
use humhub\modules\user\models\User;
use humhub\widgets\DataTableRecordDetail;
use Yii;
use yii\db\ActiveQuery;
use yii\db\Expression;

/**
 * The detail of a Space in the administration's Space table: its description, join policy
 * and default content visibility, then its members (the owner, admins and moderators first,
 * with their role) and the groups whose members are added to it.
 *
 * Facts are keyed `'description'`, `'joinPolicy'`, `'contentVisibility'`; lists `'members'`,
 * `'groups'`; the members limited by their query: the first `LIST_LIMIT` and their `total`.
 *
 * @since 1.20
 */
class SpaceDetail extends DataTableRecordDetail
{
    public Space $space;

    /**
     * @inheritdoc
     */
    public function init()
    {
        $visibility = $this->space->default_content_visibility;
        $this->facts = [
            'description' => ['label' => Yii::t('AdminModule.space', 'Description'), 'value' => (string)$this->space->description, 'wide' => true],
            'joinPolicy' => ['label' => Yii::t('AdminModule.space', 'Join policy'), 'value' => Space::joinPolicyOptions()[$this->space->join_policy] ?? ''],
            'contentVisibility' => ['label' => Yii::t('AdminModule.space', 'Default content visibility'), 'value' => $visibility === null || $visibility === ''
                ? ''
                : ((int)$visibility === Content::VISIBILITY_PUBLIC ? Yii::t('AdminModule.space', 'Public') : Yii::t('AdminModule.space', 'Private'))],
        ];

        $groups = GroupSpace::find()->joinWith('group')->where(['space_id' => $this->space->id])->all();

        $this->lists = [
            'members' => [
                'title' => Yii::t('AdminModule.space', 'Members'),
                // The names keep room beside their role chip
                'wide' => true,
                // The first members only, as the widget shows no more
                'items' => array_map(self::memberItem(...), self::members($this->space, static::LIST_LIMIT)),
                'total' => (int)self::memberQuery($this->space)->count(),
                'showAllUrl' => ['/admin/space/members', 'id' => $this->space->id],
            ],
            'groups' => [
                'title' => Yii::t('AdminModule.space', 'Groups'),
                'help' => Yii::t('AdminModule.space', 'Members of these groups are added to this Space automatically'),
                'items' => array_map(static fn(GroupSpace $groupSpace): array => ['label' => $groupSpace->group->name], $groups),
                'empty' => Yii::t('AdminModule.space', 'None'),
            ],
        ];
        $this->recordUrl ??= $this->space->getUrl();
        $this->recordLabel = $this->recordLabel ?: Yii::t('AdminModule.space', 'Open Space');

        parent::init();
    }

    /**
     * A Space's members: the owner first, then its admins, its moderators and the other members,
     * each by name
     *
     * @internal used by the dialog of the members (`admin/space/members`)
     * @param int|null $limit the most members to return, null for all
     * @return array[] each `user` and `role` (the name of the owner's, an admin's or a
     * moderator's role; null for the other members)
     */
    public static function members(Space $space, ?int $limit = null): array
    {
        $roles = [
            Space::USERGROUP_OWNER => Yii::t('AdminModule.space', 'Owner'),
            Space::USERGROUP_ADMIN => Yii::t('AdminModule.space', 'Admin'),
            Space::USERGROUP_MODERATOR => Yii::t('AdminModule.space', 'Moderator'),
        ];
        $ownerId = (int)$space->created_by;
        $query = self::memberQuery($space)
            ->with('user.profile')
            ->orderBy(new Expression('CASE WHEN space_membership.user_id = :owner THEN 0 WHEN space_membership.group_id = :admin THEN 1 WHEN space_membership.group_id = :moderator THEN 2 ELSE 3 END', [
                ':owner' => $ownerId,
                ':admin' => Space::USERGROUP_ADMIN,
                ':moderator' => Space::USERGROUP_MODERATOR,
            ]))
            ->addOrderBy(['profile.firstname' => SORT_ASC, 'profile.lastname' => SORT_ASC, 'user.username' => SORT_ASC])
            ->limit($limit);

        return array_map(static fn(Membership $membership): array => [
            'user' => $membership->user,
            'role' => (int)$membership->user_id === $ownerId
                ? $roles[Space::USERGROUP_OWNER]
                : $roles[$membership->group_id] ?? null,
        ], $query->all());
    }

    /**
     * A member of {@see self::members()} as a list item or dialog entry, with their role as chip
     *
     * @internal used by the dialog of the members (`admin/space/members`)
     */
    public static function memberItem(array $member): array
    {
        return GroupDetail::userItem($member['user']) + ['badge' => $member['role']];
    }

    /**
     * The memberships of a Space's enabled members
     *
     * @internal used by the dialog of the members (`admin/space/members`)
     */
    public static function memberQuery(Space $space): ActiveQuery
    {
        return Membership::find()
            ->joinWith(['user', 'user.profile'])
            ->where([
                'space_membership.space_id' => $space->id,
                'space_membership.status' => Membership::STATUS_MEMBER,
                'user.status' => User::STATUS_ENABLED,
            ]);
    }
}
