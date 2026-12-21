<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\widgets;

use humhub\modules\admin\components\SpaceTable;
use humhub\modules\content\models\Content;
use humhub\modules\content\widgets\richtext\converter\RichTextToPlainTextConverter;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\GroupSpace;
use humhub\modules\user\models\User;
use humhub\widgets\bootstrap\Badge;
use humhub\widgets\DataTableRecordDetail;
use Yii;
use yii\db\ActiveQuery;
use yii\db\Expression;

/**
 * The detail of a Space in the administration's Space table: its settings (join policy, default
 * content visibility, what it hides, tags, sort order, then the owner, visibility, status and
 * creation date while the table does not show them as columns), its About text (the section
 * stays, with its title alone, when the Space has none), then its members (the owner, admins and
 * moderators first, with their role) and the groups whose members are added to it.
 *
 * The description is the table's subtitle: not repeated. Sections `'settings'` and `'about'`.
 * Facts are keyed `'joinPolicy'`, `'contentVisibility'`, `'hidden'`, `'owner'`, `'visibility'`,
 * `'status'`, `'createdAt'`, `'tags'`, `'sortOrder'` and `'about'`; lists `'members'`, `'groups'`; the members limited by their query: the first
 * `LIST_LIMIT` and their `total`.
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
        $this->sections = [
            'settings' => Yii::t('AdminModule.space', 'Settings'),
            'about' => Yii::t('AdminModule.space', 'About'),
        ];
        $this->facts = array_merge([
            'joinPolicy' => ['label' => Yii::t('AdminModule.space', 'Join policy'), 'value' => Space::joinPolicyOptions()[$this->space->join_policy] ?? ''],
            // The Space's own, otherwise the default of all Spaces
            'contentVisibility' => ['label' => Yii::t('AdminModule.space', 'Default content visibility'), 'value' => $this->space->getDefaultContentVisibility() === Content::VISIBILITY_PUBLIC
                ? Yii::t('AdminModule.space', 'Public')
                : Yii::t('AdminModule.space', 'Private')],
            'hidden' => ['label' => Yii::t('AdminModule.space', 'Hidden'), 'value' => $this->hiddenParts()],
            // The table's optional columns: left out while it shows them
            'owner' => ['label' => Yii::t('AdminModule.space', 'Owner'), 'value' => (string)$this->space->ownerUser?->displayName],
            'visibility' => ['label' => Yii::t('AdminModule.space', 'Visibility'), 'html' => (string)Badge::neutral($this->space->visibility == Space::VISIBILITY_NONE
                ? Yii::t('SpaceModule.base', 'Private')
                : Yii::t('SpaceModule.base', 'Public'))],
            'status' => ['label' => Yii::t('AdminModule.space', 'Status'), 'html' => $this->statusBadge()],
            'createdAt' => ['label' => Yii::t('AdminModule.space', 'Created'), 'value' => $this->space->created_at ? Yii::$app->formatter->asDate($this->space->created_at) : ''],
            'tags' => ['label' => Yii::t('AdminModule.space', 'Tags'), 'value' => implode(', ', $this->space->getTags())],
            'sortOrder' => ['label' => Yii::t('AdminModule.space', 'Sort order'), 'value' => (string)$this->space->sort_order],
        ], [
            'about' => [
                'label' => '',
                'value' => trim(RichTextToPlainTextConverter::process((string)$this->space->about)),
                'section' => 'about',
            ],
        ]);

        $groups = GroupSpace::find()->joinWith('group')->where(['space_id' => $this->space->id])->all();

        $this->lists = [
            'members' => [
                'title' => Yii::t('AdminModule.space', 'Members'),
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
     * The Space's status as the table's Status column shows it
     */
    private function statusBadge(): string
    {
        $status = SpaceTable::statusCell((int)$this->space->status)[0] ?? null;

        return $status === null ? '' : (string)Badge::instance($status['text'], $status['tone'] ?? null);
    }

    /**
     * What the Space hides (its "Advanced" settings), or "None"
     */
    private function hiddenParts(): string
    {
        $settings = $this->space->getAdvancedSettings();
        $hidden = array_keys(array_filter([
            Yii::t('AdminModule.space', 'Members') => $settings->hideMembers,
            Yii::t('AdminModule.space', 'About page') => $settings->hideAbout,
            Yii::t('AdminModule.space', 'Activities') => $settings->hideActivities,
            Yii::t('AdminModule.space', 'Followers') => $settings->hideFollowers,
        ]));

        return $hidden ? implode(', ', $hidden) : Yii::t('AdminModule.space', 'None');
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
