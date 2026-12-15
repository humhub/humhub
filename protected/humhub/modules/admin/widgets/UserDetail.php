<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\widgets;

use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\file\libs\FileQuota;
use humhub\modules\space\components\ActiveQuerySpace;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\Image as SpaceImage;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use humhub\modules\user\serializers\UserSerializer;
use humhub\widgets\DataTableRecordDetail;
use Yii;

/**
 * The detail of a user in the administration's user table: the profile fields of the People
 * card, username, language, time zone and storage, then the user's groups and Spaces (hidden
 * Spaces only for a viewer who may see them).
 *
 * Facts are keyed `profile.<internal name>` for the profile fields (e.g. `'profile.mobile'`), then
 * `'email'`, `'username'`, `'language'`, `'timezone'` and `'storage'`; lists `'groups'` and `'spaces'`. Modules change them on
 * `EVENT_INIT`, e.g. a two-factor module inserting its fact after the username (the Spaces list,
 * limited by its query, holds the first `LIST_LIMIT` Spaces and their `total`):
 *
 * ```php
 * Event::on(UserDetail::class, UserDetail::EVENT_INIT, static function ($event): void {
 *     $event->sender->facts = DataTableRecordDetail::insertAfter($event->sender->facts, 'username', [
 *         'twofa' => ['label' => '2FA', 'html' => Badge::success(Yii::t('TwofaModule.base', 'On'))],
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
        $this->facts = array_merge(UserSerializer::cardFacts($this->user), $this->accountFacts());
        $this->lists = ['groups' => $this->groupList(), 'spaces' => $this->spaceList()];
        $this->recordUrl ??= ['/admin/user/edit', 'id' => $this->user->id];
        $this->recordLabel = $this->recordLabel ?: Yii::t('AdminModule.user', 'Open account');

        parent::init();
    }

    private function accountFacts(): array
    {
        $languages = Yii::$app->i18n->getAllowedLanguages();
        $quota = new FileQuota($this->user);
        $usage = Yii::$app->formatter->asShortSize($quota->getUsage(), 1);

        return [
            // The table's subtitle, which may be cut off there: the keyboard reads it in full here
            'email' => ['label' => $this->user->getAttributeLabel('email'), 'value' => (string)$this->user->email],
            'username' => ['label' => Yii::t('AdminModule.user', 'Username'), 'value' => $this->user->username],
            'language' => ['label' => Yii::t('AdminModule.user', 'Language'), 'value' => $languages[$this->user->language] ?? $this->user->language],
            'timezone' => ['label' => Yii::t('AdminModule.user', 'Time zone'), 'value' => $this->user->time_zone],
            'storage' => [
                'label' => Yii::t('AdminModule.user', 'Storage used'),
                'value' => $quota->getLimit() > 0
                    ? Yii::t('AdminModule.user', '{used} of {limit}', ['used' => $usage, 'limit' => Yii::$app->formatter->asShortSize($quota->getLimit(), 0)])
                    : $usage,
            ],
        ];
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
     * A group of a user as a list item or dialog entry, with a "Manager" chip
     *
     * @internal used by the dialog of the groups (`admin/user/groups`)
     */
    public static function groupItem(GroupUser $membership, bool $canManageGroups): array
    {
        return [
            'label' => $membership->group->name,
            'icon' => 'users',
            'badge' => $membership->is_group_manager ? Yii::t('AdminModule.user', 'Manager') : null,
            'url' => $canManageGroups ? ['/admin/group/edit', 'id' => $membership->group_id] : null,
        ];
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
        $canManage = Yii::$app->user->can(ManageGroups::class);

        return [
            'title' => Yii::t('AdminModule.user', 'Groups'),
            // The names keep room beside their "Manager" chip
            'wide' => true,
            'items' => array_map(static fn(GroupUser $membership): array => self::groupItem($membership, $canManage), $memberships),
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
