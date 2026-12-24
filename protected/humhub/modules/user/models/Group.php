<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\models;

use humhub\components\ActiveRecord;
use humhub\libs\ParameterEvent;
use humhub\libs\SafeBaseUrl;
use humhub\helpers\Html;
use humhub\modules\admin\components\BaseAdminPermission;
use humhub\modules\admin\notifications\ExcludeGroupNotification;
use humhub\modules\admin\notifications\IncludeGroupNotification;
use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\space\models\Space;
use humhub\modules\space\permissions\CreatePrivateSpace;
use humhub\modules\space\permissions\CreatePublicSpace;
use humhub\modules\user\components\ActiveQueryUser;
use humhub\modules\user\components\PermissionManager;
use humhub\modules\user\models\forms\EditGroupForm;
use humhub\modules\user\Module;
use Throwable;
use Yii;
use yii\base\InvalidConfigException;
use yii\db\ActiveQuery;
use yii\db\Expression;
use yii\db\StaleObjectException;

/**
 * This is the model class for table "group".
 *
 * @property int $id
 * @property int $space_id
 * @property string $name
 * @property string $description
 * @property int $parent_group_id
 * @property string $created_at
 * @property int $created_by
 * @property int $sort_order
 * @property int $show_at_directory
 * @property int $show_at_registration
 * @property string $updated_at
 * @property int $updated_by
 * @property int $is_admin_group
 * @property int $is_default_group
 * @property int $is_protected
 * @property int $notify_users
 * @property int $file_quota the file storage of each member in MB, 0 = unlimited (since 1.20, see {@see \humhub\modules\file\libs\FileQuota})
 *
 * @property User[] $manager
 * @property Space|null $defaultSpace
 * @property GroupUser[] groupUsers
 * @property GroupSpace[] groupSpaces
 */
class Group extends ActiveRecord
{
    public const EVENT_GET_REGISTRATION_GROUPS = 'getRegistrationGroups';
    public const SCENARIO_EDIT = 'edit';
    public const SCENARIO_MANAGER = 'manager';

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'group';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            // is_protected is set by code only (e.g. by modules), never from a request
            [['sort_order', 'notify_users', 'is_default_group', '!is_protected'], 'integer'],
            [['description'], 'string'],
            [['name'], 'string', 'max' => 120],
            [['file_quota'], 'default', 'value' => 0],
            [['file_quota'], 'integer', 'min' => 0],
            ['show_at_registration', 'validateShowAtRegistration'],
            ['is_default_group', 'validateIsDefaultGroup'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function scenarios()
    {
        $scenarios = parent::scenarios();

        $scenarios[self::SCENARIO_MANAGER] = ['defaultSpaceGuid'];

        if ($this->is_admin_group) {
            $this->removeScenarioAttributes($scenarios, [
                'defaultSpaceGuid',
                'updateSpaceMemberships',
                'managerGuids',
                'show_at_registration',
                'is_default_group',
            ]);
        }

        return $scenarios;
    }

    /**
     * @inheritdoc
     */
    public function beforeDelete()
    {
        GroupSpace::deleteAll(['group_id' => $this->id]);

        return parent::beforeDelete();
    }

    public function validateShowAtRegistration($attribute, $params): void
    {
        if ($this->is_admin_group && $this->show_at_registration) {
            $this->addError($attribute, 'Admin group can\'t be a registration group!');
        }
    }

    /**
     * Validate default group
     * @param string $attribute
     */
    public function validateIsDefaultGroup($attribute): void
    {
        if ($this->is_admin_group && $this->is_default_group) {
            $this->addError($attribute, 'Admin group can\'t be a default group!');
        }

        if ($this->getOldAttribute($attribute) && !$this->is_default_group) {
            $this->addError($attribute, 'One group must be a default!');
        }
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => Yii::t('UserModule.base', 'Name'),
            'defaultSpaceGuid' => Yii::t('UserModule.base', 'Default Space'),
            'managerGuids' => Yii::t('UserModule.base', 'Group Manager(s)'),
            'description' => Yii::t('UserModule.base', 'Description'),
            'created_at' => Yii::t('UserModule.base', 'Created at'),
            'created_by' => Yii::t('UserModule.base', 'Created by'),
            'updated_at' => Yii::t('UserModule.base', 'Updated at'),
            'updated_by' => Yii::t('UserModule.base', 'Updated by'),
            'show_at_registration' => Yii::t('UserModule.base', 'Show At Registration'),
            'show_at_directory' => Yii::t('UserModule.base', 'Visible'),
            'sort_order' => Yii::t('UserModule.base', 'Sort order'),
            'notify_users' => Yii::t('UserModule.base', 'Enable Notifications'),
            'is_default_group' => Yii::t('UserModule.base', 'Default Group'),
            'file_quota' => Yii::t('UserModule.base', 'File storage quota (MB)'),
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeHints()
    {
        return [
            'managerGuids' => Yii::t('UserModule.base', 'The Group Manager can approve pending registrations of this group.'),
            'notify_users' => Yii::t('AdminModule.user', 'Send notifications to users when added to or removed from the group.'),
            'show_at_registration' => Yii::t('AdminModule.user', 'Make the group selectable at registration.'),
            'show_at_directory' => Yii::t('AdminModule.user', 'Will be used as a filter in \'People\'.'),
            'is_default_group' => Yii::t('AdminModule.user', 'Applied to new or existing users without any other group membership.'),
            'file_quota' => Yii::t('AdminModule.user', 'Storage space each member may use for uploaded files, including versions and previews. Members get the highest quota of their groups. 0 = unlimited.'),
        ];
    }

    /**
     * @return null|Space[]
     * @since 1.8
     */
    public function getDefaultSpaces()
    {
        return Space::find()
            ->innerJoin('group_space', 'space.id = group_space.space_id')
            ->where(['group_space.group_id' => $this->id])
            ->all();
    }

    public function beforeSave($insert)
    {
        if (empty($this->sort_order)) {
            $this->sort_order = 100;
        }

        if ($this->getOldAttribute('is_default_group') && !$this->is_default_group) {
            $this->is_default_group = 1;
            return false;
        }

        if ($this->show_at_registration && $this->is_admin_group) {
            // Admin group cannot be shown at registration
            $this->show_at_registration = 0;
        }

        if ($this->is_default_group && $this->is_admin_group) {
            // Admin group cannot be default
            $this->is_default_group = 0;
        }

        return parent::beforeSave($insert);
    }

    /**
     * @inheritdoc
     */
    public function afterSave($insert, $changedAttributes): void
    {
        if ($this->is_default_group) {
            // Only single group can be default:
            Group::updateAll(['is_default_group' => '0'], ['!=', 'id', $this->id]);
        }

        parent::afterSave($insert, $changedAttributes);

    }

    /**
     * @inheritdoc
     */
    public function afterDelete(): void
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('user');
        if ($defaultGroup = $module->getDefaultGroup()) {
            $defaultGroup->assignDefaultGroup();
        }

        parent::afterDelete();
    }

    /**
     * Assign users to this Default Group who were not assigned to any other group before
     */
    public function assignDefaultGroup(): void
    {
        if (empty($this->id) || !$this->is_default_group || $this->is_admin_group) {
            return;
        }

        Yii::$app->getDb()->createCommand('INSERT INTO group_user (user_id, group_id, created_at, updated_at)
            SELECT user.id, :defaultGroupId, NOW(), NOW()
              FROM user
              LEFT JOIN group_user ON group_user.user_id = user.id
             WHERE group_user.id IS NULL
               AND user.status != :userStatusSoftDeleted', [
            ':defaultGroupId' => $this->id,
            ':userStatusSoftDeleted' => User::STATUS_SOFT_DELETED,
        ])->execute();
    }

    /**
     * Returns the admin group.
     * @return Group
     */
    public static function getAdminGroup()
    {
        return self::findOne(['is_admin_group' => '1']);
    }

    public static function getAdminGroupId(): int
    {
        $adminGroupId = Yii::$app->getModule('user')->settings->get('group.adminGroupId');
        if ($adminGroupId === null) {
            $adminGroupId = self::getAdminGroup()->id;
            Yii::$app->getModule('user')->settings->set('group.adminGroupId', $adminGroupId);
        }
        return $adminGroupId;
    }

    /**
     * Returns all user which are defined as manager in this group as ActiveQuery.
     */
    public function getManager(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])
            ->via('groupUsers', function ($query): void {
                $query->where(['is_group_manager' => '1']);
            });
    }

    /**
     * Get query of all active managers of this group and parent group(if it is allowed by the module setting $groupManagerInheritance)
     * @since 1.18
     */
    public function getAllManagers(): ActiveQuery
    {
        if ($this->parent_group_id === null || !Yii::$app->getModule('admin')->groupManagerInheritance) {
            $query = $this->getManager();
        } else {
            $query = User::find()
                ->joinWith('groupUsers')
                ->where([GroupUser::tableName() . '.is_group_manager' => 1])
                ->andWhere([GroupUser::tableName() . '.group_id' => [$this->id, $this->parent_group_id]])
                ->distinct();
        }

        return $query->andWhere([User::tableName() . '.status' => User::STATUS_ENABLED]);
    }

    /**
     * Checks if this group has at least one Manager(even from parent group) assigned.
     */
    public function hasManager(): bool
    {
        return $this->getAllManagers()->exists();
    }

    /**
     * Returns the GroupUser relation for a given user.
     * @param User|string $user
     *
     * @return GroupUser|null
     */
    public function getGroupUser($user)
    {
        $userId = ($user instanceof User) ? $user->id : $user;
        return GroupUser::findOne(['user_id' => $userId, 'group_id' => $this->id]);
    }

    /**
     * Returns all GroupUser relations for this group as ActiveQuery.
     * @return ActiveQuery
     */
    public function getGroupUsers()
    {
        return $this->hasMany(GroupUser::class, ['group_id' => 'id']);
    }

    /**
     * Get Active Query of all GroupUser relations of this group including its subgroups
     * @since 1.18.3
     */
    public function getAllGroupUsers(): ActiveQuery
    {
        if ($this->parent_group_id === null) {
            // Get GroupUser relations of this Parent Group and all Sub-Groups
            return GroupUser::find()
                ->where(['OR',
                    ['group_id' => $this->id],
                    ['group_id' => $this->getSubGroups()->select('id')],
                ]);
        }

        // Get GroupUser relations only of this Sub-Group
        return $this->getGroupUsers();
    }

    public function getSubGroups(): ActiveQuery
    {
        return $this->hasMany(Group::class, ['parent_group_id' => 'id']);
    }

    public function getSubGroupUsers(): ActiveQuery
    {
        return $this->hasMany(GroupUser::class, ['group_id' => 'id'])
            ->via('subGroups')
            ->groupBy('user_id');
    }

    public function getSubGroupUsersCount(): int
    {
        return $this->parent_group_id === null ? $this->getSubGroupUsers()->count() : 0;
    }

    /**
     * Returns all member user of this group as ActiveQuery
     *
     * @return ActiveQueryUser
     */
    public function getUsers()
    {
        $query = User::find();
        $query->leftJoin('group_user', 'group_user.user_id=user.id AND group_user.group_id=:groupId', [
            ':groupId' => $this->id,
        ]);
        $query->andWhere(['IS NOT', 'group_user.id', new Expression('NULL')]);
        $query->multiple = true;

        return $query;
    }

    /**
     * Checks if this group has at least one user assigned.
     * @return bool
     */
    public function hasUsers()
    {
        return $this->getUsers()->count() > 0;
    }

    public function isManager($user): bool
    {
        $userId = ($user instanceof User) ? $user->id : $user;
        return $this->getGroupUsers()->where(['user_id' => $userId, 'is_group_manager' => true])->exists();
    }

    /**
     * @return bool
     */
    public function isMember($user)
    {
        return $this->getGroupUser($user) != null;
    }

    /**
     * Adds a user to the group. This function will skip if the user is already a member of the group.
     *
     * @param User $user user id or user model
     * @param bool $isManager mark as group manager
     * @return bool true - on success adding user, false - if already member or cannot be added by some reason
     * @throws InvalidConfigException
     */
    public function addUser($user, $isManager = false)
    {
        if ($this->isMember($user)) {
            return false;
        }

        $userId = ($user instanceof User) ? $user->id : $user;

        $newGroupUser = new GroupUser();
        $newGroupUser->user_id = $userId;
        $newGroupUser->group_id = $this->id;
        $newGroupUser->created_at = date('Y-m-d H:i:s');
        $newGroupUser->created_by = Yii::$app->user->id;
        $newGroupUser->is_group_manager = $isManager;
        if ($newGroupUser->save()) {
            if ($user instanceof User) {
                // Drop stale cached group relations/flags on the passed instance
                // so a following isSystemAdmin()/getGroups() sees this membership.
                $user->invalidateGroupCache();
            }
            if ($this->notify_users && !Yii::$app->user->isGuest) {
                if (!($user instanceof User)) {
                    $user = User::findOne(['id' => $user]);
                }
                IncludeGroupNotification::send($user, $this, Yii::$app->user->identity, dedupe: false);
            }
            return true;
        }

        return false;
    }

    /**
     * Removes a user from the group.
     * @param User|string $user userId or user model
     * @return bool
     * @throws Throwable
     * @throws StaleObjectException
     */
    public function removeUser($user)
    {
        $groupUser = $this->getGroupUser($user);
        if (!$groupUser) {
            return false;
        }

        if ($groupUser->delete()) {
            if ($user instanceof User) {
                $user->invalidateGroupCache();
            }
            if ($this->notify_users && !Yii::$app->user->isGuest) {
                if (!($user instanceof User)) {
                    $user = User::findOne(['id' => $user]);
                }
                ExcludeGroupNotification::send($user, $this, Yii::$app->user->identity, dedupe: false);
            }
            return true;
        }

        return false;
    }

    /**
     * Notifies groups admins for approval of new user via e-mail.
     * This should be done after a new user is created and approval is required.
     *
     * @param User $user
     * @return true|null
     * @todo Create message template, move message into translation
     */
    public static function notifyAdminsForUserApproval($user)
    {
        // No admin approval required
        if ($user->status != User::STATUS_NEED_APPROVAL
            || !Yii::$app->getModule('user')->settings->get('auth.needApproval', 'user')) {
            return null;
        }

        if ($user->registrationGroupId == null) {
            return null;
        }

        $group = self::findOne($user->registrationGroupId);
        $approvalUrl = SafeBaseUrl::to(['/admin/approval'], true);

        foreach ($group->getAllManagers()->each() as $manager) {
            Yii::$app->i18n->setUserLocale($manager);

            $html = Yii::t(
                'UserModule.auth',
                'Hello {displayName},',
                ['displayName' => Html::encode($manager->displayName)],
            ) . "<br><br>\n\n"
                . Yii::t(
                    'UserModule.auth',
                    'a new user {displayName} needs approval.',
                    ['displayName' => Html::encode($user->displayName)],
                ) . "<br><br>\n\n"
                . Yii::t('UserModule.auth', 'Please click on the link below to view request:')
                . "<br>\n\n"
                . Html::a($approvalUrl, $approvalUrl) . "<br/> <br/>\n";

            $mail = Yii::$app->mailer->compose(['html' => '@humhub/views/mail/TextOnly'], [
                'message' => $html,
            ]);

            $mail->setTo($manager->email);
            $mail->setSubject(Yii::t('UserModule.auth', 'New user needs approval'));
            $mail->send();
        }

        Yii::$app->i18n->autosetLocale();

        return true;
    }

    /**
     * Returns groups which are available in user registration
     *
     * @return Group[] the groups which can be selected in registration
     */
    public static function getRegistrationGroups(?User $user = null)
    {
        if (Yii::$app->getModule('user')->settings->get('auth.showRegistrationUserGroup')) {
            $groups = self::find()
                ->where(['show_at_registration' => 1, 'is_admin_group' => 0])
                ->orderBy('name ASC')
                ->all();
        }

        if (empty($groups)) {
            $groups = [];
            if ($defaultGroup = Yii::$app->getModule('user')->getDefaultGroup()) {
                $groups[] = $defaultGroup;
            }
        }

        $evt = new ParameterEvent([
            'user' => $user,
            'groups' => $groups,
        ]);
        ParameterEvent::trigger(static::class, static::EVENT_GET_REGISTRATION_GROUPS, $evt);

        return $evt->parameters['groups'];
    }

    /**
     * @return array|\yii\db\ActiveRecord[]
     */
    public static function getDirectoryGroups()
    {
        return self::find()->where(['show_at_directory' => '1'])->orderBy([
            'sort_order' => SORT_ASC,
            'name' => SORT_ASC,
        ])->all();
    }

    /**
     * Returns all GroupSpace relations for this group as ActiveQuery.
     * @since 1.8
     */
    public function getGroupSpaces(): ActiveQuery
    {
        return $this->hasMany(GroupSpace::class, ['group_id' => 'id']);
    }

    /**
     * Get query of all GroupSpace relations of this group and parent group
     * @since 1.18
     */
    public function getAllGroupSpaces(): ActiveQuery
    {
        if ($this->parent_group_id === null) {
            return $this->getGroupSpaces();
        }

        return GroupSpace::find()
            ->where(['group_id' => [$this->id, $this->parent_group_id]]);
    }

    /**
     * Check if this Group can be deleted by current User
     *
     * @return bool
     * @since 1.9
     */
    public function canDelete()
    {
        return Yii::$app->user->can(ManageGroups::class) && !(
            $this->isNewRecord
                || $this->is_admin_group
                || $this->is_default_group
                || $this->is_protected
        );
    }

    /**
     * Check if this Group can be managed by current User
     *
     * @since 1.18
     */
    public function canManage(): bool
    {
        if (Yii::$app->user->isGuest) {
            return false;
        }

        if ($this->is_admin_group && !Yii::$app->user->isAdmin()) {
            return false;
        }

        return (Yii::$app->user->can(ManageGroups::class)
            || $this->getAllManagers()->andWhere([User::tableName() . '.id' => Yii::$app->user->id])->exists())
            && $this->canCurrentUserGrantAdminPermissions();
    }

    /**
     * Checks if the current User holds every admin permission this Group grants to its members,
     * directly or through its parent group. Managing a group (e.g. adding members, managers or
     * subgroups) hands these permissions out, so the rule of PermissionManager::currentUserCanGrant()
     * applies, otherwise e.g. a ManageGroups holder could add himself to a group with ManageSettings.
     * The permissions to create spaces are admin permissions too, but are not counted here: they are
     * given to ordinary users, and holding them grants no administration rights.
     *
     * @return bool
     */
    private function canCurrentUserGrantAdminPermissions(): bool
    {
        return $this->isNewRecord || !$this->grantsAdminPermissionsBeyond(Yii::$app->user->getIdentity());
    }

    /**
     * Checks if this group grants its members, itself or through its parent group, an admin permission
     * the given user does not hold. The permissions to create spaces do not count, see [[canManage()]].
     *
     * @since 1.20
     */
    public function grantsAdminPermissionsBeyond(User $user): bool
    {
        if ($user->isSystemAdmin()) {
            return false;
        }

        $groupIds = array_filter([$this->id, $this->parent_group_id]);

        // Once per request, e.g. for every row of the user list; PermissionManager::clear() flushes it.
        // Stored as int, a cached `false` would count as a miss.
        return (bool)Yii::$app->runtimeCache->getOrSet([__METHOD__, $user->id, $groupIds], static function () use ($user, $groupIds): int {
            $permissionManager = $user->isCurrentUser()
                ? Yii::$app->user->getPermissionManager()
                : new PermissionManager(['subject' => $user]);

            foreach ($permissionManager->getPermissions() as $permission) {
                if ($permission instanceof BaseAdminPermission
                    && !$permission instanceof CreatePublicSpace
                    && !$permission instanceof CreatePrivateSpace
                    && $permissionManager->getGroupState($groupIds, $permission) == BaseAdminPermission::STATE_ALLOW
                    && !$permissionManager->can($permission)) {
                    return 1;
                }
            }

            return 0;
        });
    }

    public function getTypeTitle(): string
    {
        $titles = EditGroupForm::getTypeOptions();

        return $this->parent_group_id === null
            ? $titles[EditGroupForm::TYPE_NORMAL]
            : $titles[EditGroupForm::TYPE_SUBGROUP];
    }
}
