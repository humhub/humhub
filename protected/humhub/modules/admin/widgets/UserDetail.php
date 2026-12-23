<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\widgets;

use humhub\modules\admin\components\GroupTable;
use humhub\modules\admin\components\UserTable;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\file\libs\FileQuota;
use humhub\modules\space\components\ActiveQuerySpace;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\Image as SpaceImage;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use humhub\modules\user\serializers\UserSerializer;
use humhub\widgets\DataTableRecordDetail;
use Yii;

/**
 * The detail of a user in the administration's user table: the profile fields of the People
 * card (section "Profile"), below them the account (username, last login, registration date,
 * source (for System Administrators), status, storage used: section "Account", inside "Profile";
 * a box of its own in place of the groups while the table shows them as a column), then the user's groups and Spaces (hidden Spaces only for
 * a viewer who may see them). The e-mail address is the table's subtitle: not repeated, nor what
 * the table shows as columns.
 *
 * Sections are keyed `'profile'` and `'account'`; facts `profile.<internal name>` for the profile
 * fields (e.g. `'profile.mobile'`), then `'username'`, `'lastLogin'`, `'createdAt'`, `'source'`,
 * `'status'` and `'storage'`; lists
 * `'groups'` and `'spaces'`. Modules change them on `EVENT_INIT`, e.g. a two-factor module
 * inserting its fact after the username, which puts it into the "Account" section (the Spaces
 * list, limited by its query, holds the first `LIST_LIMIT` Spaces and their `total`):
 *
 * ```php
 * Event::on(UserDetail::class, UserDetail::EVENT_INIT, static function ($event): void {
 *     $event->sender->facts = DataTableRecordDetail::insertAfter($event->sender->facts, 'username', [
 *         'twofa' => ['label' => '2FA', 'badge' => ['text' => Yii::t('TwofaModule.base', 'On'), 'tone' => 'success']],
 *     ]);
 * });
 * ```
 *
 * @since 1.20
 */
class UserDetail extends DataTableRecordDetail
{
    public User $user;

    /**
     * @inheritdoc
     */
    public function init()
    {
        $this->sections = [
            'profile' => Yii::t('AdminModule.user', 'Profile'),
            'account' => ['title' => Yii::t('AdminModule.user', 'Account'), 'in' => 'profile'],
        ];
        $formatter = Yii::$app->formatter;
        $this->facts = array_merge(
            array_map(static fn(array $fact): array => $fact + ['section' => 'profile'], UserSerializer::cardFacts($this->user)),
            [
                // Left out while the table shows them as columns
                'username' => ['label' => Yii::t('AdminModule.user', 'Username'), 'value' => $this->user->username, 'section' => 'account'],
                'lastLogin' => ['label' => Yii::t('AdminModule.user', 'Last login'), 'value' => $this->user->last_login
                    ? $formatter->asDate($this->user->last_login)
                    : Yii::t('AdminModule.user', 'never')],
                'createdAt' => ['label' => Yii::t('AdminModule.user', 'Registered'), 'value' => $this->user->created_at ? $formatter->asDate($this->user->created_at) : ''],
                // For System Administrators only, as the column
                // Badges as the columns', setting their filters
                'source' => ['label' => Yii::t('AdminModule.user', 'Source'), 'badge' => Yii::$app->user->isAdmin()
                    ? ['text' => UserTable::sourceTitle($this->user->user_source), 'filter' => 'source', 'value' => (string)$this->user->user_source]
                    : null],
                'status' => ['label' => Yii::t('AdminModule.user', 'Status'), 'badge' => ($status = UserTable::statusCell((int)$this->user->status)[0] ?? null)
                    ? $status + ['filter' => 'status']
                    : null],
                'storage' => ['label' => Yii::t('AdminModule.user', 'Storage used'), 'value' => $formatter->asShortSize((new FileQuota($this->user))->getUsage(), 1)],
            ],
        );
        $this->lists = ['groups' => $this->groupList(), 'spaces' => $this->spaceList()];
        $this->recordUrl ??= ['/admin/user/edit', 'id' => $this->user->id];
        $this->recordLabel = $this->recordLabel ?: Yii::t('AdminModule.user', 'Open account');

        parent::init();
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // While the table shows the groups, their box leaves the detail: the account takes its place, a box of its own
        // after the profile
        if (in_array('groups', $this->columns ?? [], true) && is_array($this->sections['account'] ?? null)) {
            unset($this->sections['account']['in']);
        }

        return parent::run();
    }

    /**
     * The groups of a user, in the order of the groups, with whether the user manages them
     *
     * @internal used by the dialog of the groups (`admin/user/groups`)
     * @return GroupUser[]
     */
    public static function groupMemberships(User $user): array
    {
        return GroupUser::find()->joinWith('group')->where(['user_id' => $user->id])
            ->orderBy(['group.sort_order' => SORT_ASC, 'group.name' => SORT_ASC])->all();
    }

    /**
     * A group of a user as a list item or dialog entry, with a "Manager" chip; a link to the group
     * for the groups the viewer may manage
     *
     * @param int[] $manageable the ids of those groups ({@see manageableGroupIds()})
     * @internal used by the dialog of the groups (`admin/user/groups`)
     */
    public static function groupItem(GroupUser $membership, array $manageable): array
    {
        return [
            'label' => $membership->group->name,
            'icon' => 'users',
            'badge' => $membership->is_group_manager ? Yii::t('AdminModule.user', 'Manager') : null,
            'url' => in_array((int)$membership->group_id, $manageable, true) ? ['/admin/group/edit', 'id' => $membership->group_id] : null,
        ];
    }

    /**
     * The ids of the groups of these memberships the viewer may manage, as the group table decides
     * ({@see GroupTable::manageableIds()}: not the administrators' group for others than System
     * Administrators, a group manager's own groups)
     *
     * @param GroupUser[] $memberships
     * @return int[]
     * @internal used by the dialog of the groups (`admin/user/groups`)
     */
    public static function manageableGroupIds(array $memberships): array
    {
        return (new GroupTable())->manageableIds(array_map(static fn(GroupUser $membership): Group => $membership->group, $memberships));
    }

    /**
     * The Spaces a user is a member of that the viewer may see: hidden ones only for those who
     * may manage Spaces (and for their own members)
     *
     * @internal used by the dialog of the Spaces (`admin/user/spaces`)
     */
    public static function spaceQuery(User $user): ActiveQuerySpace
    {
        return self::viewableSpaceQuery()
            ->andWhere(['space.id' => Membership::find()->select('space_id')->where(['user_id' => $user->id, 'status' => Membership::STATUS_MEMBER])])
            ->defaultOrderBy();
    }

    /**
     * The Spaces the viewer may see in a detail: all for a System Administrator and those who may
     * manage Spaces, otherwise as everywhere (no hidden ones, but those the viewer is a member of)
     *
     * @internal used by {@see GroupDetail::defaultSpaceQuery()}
     */
    public static function viewableSpaceQuery(): ActiveQuerySpace
    {
        $query = Space::find();
        if (!Yii::$app->user->isAdmin() && !Yii::$app->user->can(ManageSpaces::class)) {
            $query->visible();
        }

        return $query;
    }

    /**
     * A Space as a list item or dialog entry
     *
     * @internal used by the dialogs of Spaces (`admin/user/spaces`, `admin/group/spaces`)
     */
    public static function spaceItem(Space $space): array
    {
        return [
            'label' => $space->name,
            'url' => $space->getUrl(),
            // 32px, sized down by the list's CSS (`--hh-content-container-image-width`)
            'image' => SpaceImage::widget(['space' => $space, 'width' => 32]),
        ];
    }

    private function groupList(): array
    {
        $memberships = self::groupMemberships($this->user);
        $manageable = self::manageableGroupIds($memberships);

        return [
            'title' => Yii::t('AdminModule.user', 'Groups'),
            'items' => array_map(static fn(GroupUser $membership): array => self::groupItem($membership, $manageable), $memberships),
            'showAllUrl' => ['/admin/user/groups', 'id' => $this->user->id],
            'empty' => Yii::t('AdminModule.user', 'No group'),
        ];
    }

    private function spaceList(): array
    {
        $query = self::spaceQuery($this->user);

        return [
            'title' => Yii::t('AdminModule.user', 'Spaces'),
            // Limited by the query: the widget shows no more
            'items' => array_map(self::spaceItem(...), (clone $query)->limit(static::LIST_LIMIT)->all()),
            'total' => (int)$query->count(),
            'showAllUrl' => ['/admin/user/spaces', 'id' => $this->user->id],
            'empty' => Yii::t('AdminModule.user', 'No Space'),
        ];
    }
}
