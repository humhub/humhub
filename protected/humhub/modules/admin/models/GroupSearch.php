<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\models;

use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\user\models\forms\EditGroupForm;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;

/**
 * Description of GroupSearch
 *
 * @author luke
 */
class GroupSearch extends Group
{
    public $type;

    public function rules(): array
    {
        return [
            [['name', 'description', 'type'], 'safe'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = Group::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
        ]);

        $dataProvider->setSort([
            'attributes' => [
                'name',
                'descriptions',
                'type' => [
                    'asc' => ['`parent_group_id` IS NULL' => SORT_ASC, 'name' => SORT_ASC],
                    'desc' => ['`parent_group_id` IS NULL' => SORT_DESC, 'name' => SORT_ASC],
                ],
            ],
            'defaultOrder' => [
                'type' => SORT_DESC,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['like', 'name', $this->name]);
        $query->andFilterWhere(['like', 'description', $this->description]);

        if (!empty($this->type)) {
            $operator = $this->type === EditGroupForm::TYPE_NORMAL ? 'IS' : 'IS NOT';
            $query->andFilterWhere([$operator, 'parent_group_id', new Expression('NULL')]);
        }

        if (!Yii::$app->user->can(ManageGroups::class)) {
            // Restrict to groups where current user is a manager
            $query->leftJoin(GroupUser::tableName(), GroupUser::tableName() . '.group_id = ' . Group::tableName() . '.id')
                ->distinct(Group::tableName() . '.id')
                ->andWhere(self::getGroupManagerQueryCondition());
        }

        return $dataProvider;
    }

    public static function getGroupManagerQueryCondition(?User $user = null): array
    {
        $managerGroupQuery = GroupUser::find()
            ->select('group_id')
            ->where(['user_id' => $user instanceof User ? $user->id : Yii::$app->user->id])
            ->andWhere(['is_group_manager' => true]);

        $parentGroupCondition = [GroupUser::tableName() . '.group_id' => $managerGroupQuery];

        if (Yii::$app->getModule('admin')->groupManagerInheritance) {
            // Include also subgroups where the user is a manager of its parent group
            return [
                'OR',
                $parentGroupCondition,
                [Group::tableName() . '.parent_group_id' => $managerGroupQuery],
            ];
        }

        // Include only parent groups
        return $parentGroupCondition;
    }

}
