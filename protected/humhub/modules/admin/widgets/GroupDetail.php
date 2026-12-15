<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\widgets;

use humhub\modules\admin\components\GroupTable;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;
use humhub\widgets\DataTableRecordDetail;
use Yii;
use yii\db\ActiveQuery;

/**
 * The detail of a group in the administration's group table: the settings of its form
 * (description, parent group of a subgroup, notifications, selectable at registration, filter in
 * People, file storage quota, sort order), then its managers, its default Spaces (hidden ones
 * only for a viewer who may see them) and, for a normal group, its subgroups.
 *
 * Facts are keyed `'description'`, `'parent'`, `'notifications'`, `'registration'`,
 * `'directory'`, `'quota'`, `'sortOrder'`; lists `'managers'`, `'spaces'`, `'subgroups'`, each
 * limited by its query: the first `LIST_LIMIT` items and their `total`.
 *
 * @since 1.20
 */
class GroupDetail extends DataTableRecordDetail
{
    public Group $group;

    /**
     * @inheritdoc
     */
    public function init()
    {
        $table = new GroupTable();
        $yesNo = static fn($value): string => $value ? Yii::t('base', 'Yes') : Yii::t('base', 'No');
        $parent = $this->group->parent_group_id === null ? null : Group::findOne(['id' => $this->group->parent_group_id]);

        $this->facts = [
            // Yii::t for the descriptions of the default groups, as the table's main cell
            'description' => ['label' => Yii::t('AdminModule.user', 'Description'), 'value' => $this->group->description ? Yii::t('AdminModule.base', $this->group->description) : '', 'wide' => true],
            'parent' => [
                'label' => Yii::t('AdminModule.user', 'Parent group'),
                'value' => $parent ? Yii::t('AdminModule.base', $parent->name) : '',
                'url' => $parent && $table->canManage($parent) ? ['/admin/group/edit', 'id' => $parent->id] : null,
            ],
            'notifications' => ['label' => Yii::t('AdminModule.user', 'Notifications'), 'value' => $this->group->notify_users ? Yii::t('AdminModule.user', 'Enabled') : Yii::t('AdminModule.user', 'Disabled')],
            'registration' => ['label' => Yii::t('AdminModule.user', 'Selectable at registration'), 'value' => $yesNo($this->group->show_at_registration)],
            'directory' => ['label' => Yii::t('AdminModule.user', 'Filter in People'), 'value' => $yesNo($this->group->show_at_directory)],
            'quota' => ['label' => Yii::t('AdminModule.user', 'File storage quota'), 'value' => (int)$this->group->file_quota > 0
                ? Yii::t('AdminModule.user', '{size} MB per member', ['size' => (int)$this->group->file_quota])
                : Yii::t('AdminModule.user', 'Unlimited')],
            'sortOrder' => ['label' => Yii::t('AdminModule.user', 'Sort order'), 'value' => (string)(int)$this->group->sort_order],
        ];

        // The first items only, as the widget shows no more
        $managers = self::managerQuery($this->group);
        $spaces = self::defaultSpaceQuery($this->group);
        $this->lists = [
            'managers' => [
                'title' => Yii::t('AdminModule.user', 'Group managers'),
                'items' => array_map(self::userItem(...), (clone $managers)->limit(static::LIST_LIMIT)->all()),
                'total' => (int)(clone $managers)->count(),
                'showAllUrl' => ['/admin/group/managers', 'id' => $this->group->id],
                'empty' => Yii::t('AdminModule.user', 'None'),
            ],
            'spaces' => [
                'title' => Yii::t('AdminModule.user', 'Default Spaces'),
                'items' => array_map(UserDetail::spaceItem(...), (clone $spaces)->limit(static::LIST_LIMIT)->all()),
                'total' => (int)(clone $spaces)->count(),
                'showAllUrl' => ['/admin/group/spaces', 'id' => $this->group->id],
                'empty' => Yii::t('AdminModule.user', 'None'),
            ],
        ];

        if ($parent === null) {
            $subgroups = self::subgroupQuery($this->group);
            $first = (clone $subgroups)->limit(static::LIST_LIMIT)->all();
            $manageable = $table->manageableIds($first);
            $this->lists['subgroups'] = [
                'title' => Yii::t('AdminModule.user', 'Subgroups'),
                'items' => array_map(static fn(Group $subgroup): array => self::subgroupItem($subgroup, $manageable), $first),
                'total' => (int)(clone $subgroups)->count(),
                'showAllUrl' => ['/admin/group/subgroups', 'id' => $this->group->id],
                'empty' => Yii::t('AdminModule.user', 'None'),
            ];
        }

        $this->recordUrl ??= $table->canManage($this->group) ? ['/admin/group/edit', 'id' => $this->group->id] : null;
        $this->recordLabel = $this->recordLabel ?: Yii::t('AdminModule.user', 'Open group settings');

        parent::init();
    }

    /**
     * A group's managers, by name
     *
     * @internal used by the dialog of the managers (`admin/group/managers`)
     */
    public static function managerQuery(Group $group): ActiveQuery
    {
        return $group->getManager()->joinWith('profile')->with('profile')
            ->orderBy(['profile.firstname' => SORT_ASC, 'profile.lastname' => SORT_ASC, 'user.username' => SORT_ASC]);
    }

    /**
     * The Spaces a group's members are added to that the viewer may see (hidden ones only for
     * those who may manage Spaces, and for their own members), by name
     *
     * @internal used by the dialog of the default Spaces (`admin/group/spaces`)
     */
    public static function defaultSpaceQuery(Group $group): ActiveQuery
    {
        return UserDetail::viewableSpaceQuery()
            ->innerJoin('group_space', 'space.id = group_space.space_id')
            ->andWhere(['group_space.group_id' => $group->id])
            ->orderBy(['space.name' => SORT_ASC]);
    }

    /**
     * A group's subgroups, in the order of the groups
     *
     * @internal used by the dialog of the subgroups (`admin/group/subgroups`)
     */
    public static function subgroupQuery(Group $group): ActiveQuery
    {
        return $group->getSubGroups()->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
    }

    /**
     * A user as a list item or dialog entry
     *
     * @internal used by the dialog of the managers (`admin/group/managers`)
     */
    public static function userItem(User $user): array
    {
        return [
            'label' => $user->displayName,
            'url' => $user->getUrl(),
            // 32px, sized down by the list's CSS (`--hh-content-container-image-width`)
            'image' => UserImage::widget(['user' => $user, 'width' => 32, 'link' => false, 'hideOnlineStatus' => true]),
        ];
    }

    /**
     * A subgroup as a list item or dialog entry, linked for a viewer who may manage it
     *
     * @internal used by the dialog of the subgroups (`admin/group/subgroups`)
     * @param int[] $manageable the ids of the subgroups the viewer may manage ({@see GroupTable::manageableIds()})
     */
    public static function subgroupItem(Group $subgroup, array $manageable): array
    {
        return [
            'label' => Yii::t('AdminModule.base', $subgroup->name),
            'icon' => 'users',
            'url' => in_array((int)$subgroup->id, $manageable, true) ? ['/admin/group/edit', 'id' => $subgroup->id] : null,
        ];
    }
}
