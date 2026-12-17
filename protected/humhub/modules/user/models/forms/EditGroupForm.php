<?php

namespace humhub\modules\user\models\forms;

use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupSpace;
use humhub\modules\user\models\User;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\GroupUser;
use Yii;

/**
 * Description of EditGroupForm
 *
 * @author buddha
 */
class EditGroupForm extends Group
{
    public const TYPE_NORMAL = 'normal';
    public const TYPE_SUBGROUP = 'subgroup';
    public string $type = self::TYPE_NORMAL;
    public $subgroups;
    public $parent;

    public $managerGuids = [];
    public $defaultSpaceGuid = [];
    public $updateSpaceMemberships = false;

    /**
     * @inheritdoc
     */
    public function afterFind()
    {
        parent::afterFind();

        if (!Yii::$app->user->can(ManageGroups::class)
            && $this->canManage()) {
            $this->setScenario(self::SCENARIO_MANAGER);
        }

        $this->type = $this->parent_group_id === null ? self::TYPE_NORMAL : self::TYPE_SUBGROUP;

        switch ($this->type) {
            case self::TYPE_NORMAL:
                $this->subgroups = Group::find()
                    ->where(['parent_group_id' => $this->id])
                    ->select('id')
                    ->column();
                break;
            case self::TYPE_SUBGROUP:
                $this->parent = [$this->parent_group_id];
                break;
        }
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        $rules = parent::rules();
        $rules[] = [['defaultSpaceGuid'], 'safe'];
        $rules[] = [['updateSpaceMemberships'], 'boolean'];
        $rules[] = [['name', 'type'], 'required'];
        $rules[] = [['managerGuids', 'show_at_registration', 'show_at_directory'], 'safe'];
        $rules[] = [['subgroups', 'parent'], 'safe'];
        $rules[] = [['type'], 'validateTypeGroups'];
        return $rules;
    }

    /**
     * @inheritdoc
     */
    public function scenarios()
    {
        $scenarios = parent::scenarios();

        $scenarios[self::SCENARIO_MANAGER][] = 'updateSpaceMemberships';

        if ($this->isNewRecord) {
            $this->removeScenarioAttributes($scenarios, 'updateSpaceMemberships');
        }

        return $scenarios;
    }

    public function validateTypeGroups()
    {
        if ($this->type === self::TYPE_SUBGROUP) {
            $this->parent = (array)$this->parent;
            if (empty($this->parent[0])) {
                $this->addError('parent', Yii::t('AdminModule.user', 'Parent group is required!'));
                return;
            }
            // Members of a subgroup get the permissions of the parent group,
            // so it must be a group the current user may manage
            $parentGroup = Group::findOne(['id' => $this->parent[0]]);
            if ($parentGroup === null || !$parentGroup->canManage()) {
                $this->addError('parent', Yii::t('AdminModule.user', 'You cannot manage the selected group!'));
                return;
            }
            if ($parentGroup->parent_group_id !== null) {
                $this->addError('parent', 'Parent group cannot be a subgroup!');
                return;
            }
            $this->parent = [$parentGroup->id];
        } elseif (is_array($this->subgroups) && $this->subgroups !== []) {
            // A new subgroup is changed and its members get the permissions of this group,
            // so it must be a group the current user may manage
            $subgroupIds = $this->isNewRecord ? [] : Group::find()
                ->select('id')
                ->where(['parent_group_id' => $this->id])
                ->column();
            foreach (Group::findAll(['id' => $this->subgroups]) as $subgroup) {
                if (!in_array($subgroup->id, $subgroupIds) && !$subgroup->canManage()) {
                    $this->addError('subgroups', Yii::t('AdminModule.user', 'You cannot manage the selected group!'));
                    return;
                }
            }
        }

        if ($this->isNewRecord) {
            return;
        }

        if (is_array($this->subgroups) && in_array($this->id, $this->subgroups)) {
            $this->addError('subgroups', 'Subgroup cannot be same current group!');
        }

        if (is_array($this->parent) && in_array($this->id, $this->parent)) {
            $this->addError('parent', 'Parent group cannot be same current group!');
        }
    }

    public function attributeLabels()
    {
        return array_merge(parent::attributeLabels(), [
            'defaultSpaceGuid' => Yii::t('AdminModule.space', 'Default Space(s)'),
            'updateSpaceMemberships' => Yii::t('AdminModule.space', 'Update Space memberships also for existing members.'),
            'type' => Yii::t('AdminModule.user', 'Group Type'),
            'subgroups' => Yii::t('AdminModule.user', 'Subgroup(s)'),
            'parent' => Yii::t('AdminModule.user', 'Parent Group'),
        ]);
    }

    /**
     * @inheritdoc
     */
    public function afterSave($insert, $changedAttributes)
    {
        if (Yii::$app->user->can(ManageGroups::class)) {
            $this->updateManagers();
            $this->updateTypeFields();
        }

        $this->updateDefaultSpaces();

        parent::afterSave($insert, $changedAttributes);
    }

    protected function updateDefaultSpaces(): void
    {
        $existingSpaceIds = GroupSpace::find()
            ->select('space_id')
            ->where(['group_id' => $this->id])
            ->column();

        $newSpaceIds = is_array($this->defaultSpaceGuid)
            ? Space::find()
                ->select('id')
                ->where(['guid' => $this->defaultSpaceGuid])
                ->column()
            : [];

        foreach (array_diff($existingSpaceIds, $newSpaceIds) as $spaceId) {
            if (!$this->canManageDefaultSpace(Space::findOne($spaceId))) {
                continue;
            }

            GroupSpace::deleteAll(['space_id' => $spaceId, 'group_id' => $this->id]);
        }

        foreach (array_diff($newSpaceIds, $existingSpaceIds) as $spaceId) {
            if (!$this->canManageDefaultSpace(Space::findOne($spaceId))) {
                continue;
            }

            $groupSpaces = new GroupSpace();
            $groupSpaces->group_id = $this->id;
            $groupSpaces->space_id = $spaceId;
            $groupSpaces->save();
        }
    }

    /**
     * Checks whether the current user may add or remove the given space as a default space of
     * this group. Users with the global ManageGroups permission may manage any space, group
     * managers (SCENARIO_MANAGER) only those they administer or own themselves.
     *
     * A space that no longer exists is treated as manageable so leftover group_space rows can
     * still be cleaned up rather than becoming undeletable through the UI.
     *
     * This is the single source of truth for the default space authorization: GroupController
     * uses it to decide which of the already selected spaces are rendered as locked in the
     * picker, updateDefaultSpaces() enforces it on save.
     *
     * @param Space|null $space
     * @return bool
     */
    public function canManageDefaultSpace(?Space $space): bool
    {
        if ($this->getScenario() !== self::SCENARIO_MANAGER) {
            return true;
        }

        return $space === null || $space->isAdmin();
    }

    protected function updateTypeFields(): void
    {
        Group::updateAll(['parent_group_id' => null], ['parent_group_id' => $this->id]);

        switch ($this->type) {
            case self::TYPE_NORMAL:
                $this->updateAttributes(['parent_group_id' => null]);
                if (is_array($this->subgroups) && $this->subgroups !== []) {
                    Group::updateAll(['parent_group_id' => $this->id], ['id' => $this->subgroups]);
                }
                break;
            case self::TYPE_SUBGROUP:
                $this->updateAttributes(['parent_group_id' => $this->parent[0] ?? null]);
                break;
        }
    }

    protected function updateManagers(): void
    {
        if (!is_array($this->managerGuids)) {
            $this->managerGuids = [];
        }

        $this->addNewManagers();
        $this->removeOldManagers();
    }

    protected function addNewManagers(): void
    {
        $managers = User::findAll(['guid' => $this->managerGuids]);
        foreach ($managers as $manager) {
            $groupUser = GroupUser::findOne(['group_id' => $this->id, 'user_id' => $manager->id]);
            if ($groupUser instanceof GroupUser && !$groupUser->is_group_manager) {
                $groupUser->is_group_manager = true;
                $groupUser->save();
            } else {
                $this->addUser($manager, true);
            }
        }
    }

    protected function removeOldManagers(): void
    {
        // Remove managers which are not contained in the current selection
        $groupUsers = GroupUser::findAll([
            'group_id' => $this->id,
            'user_id' => $this->getManager()
                ->select(User::tableName() . '.id')
                ->andWhere(['NOT IN', User::tableName() . '.guid', $this->managerGuids]),
        ]);
        foreach ($groupUsers as $groupUser) {
            $groupUser->is_group_manager = false;
            $groupUser->save();
        }
    }

    public static function getTypeOptions(): array
    {
        return [
            self::TYPE_NORMAL => Yii::t('AdminModule.user', 'Normal'),
            self::TYPE_SUBGROUP => Yii::t('AdminModule.user', 'Subgroup'),
        ];
    }
}
