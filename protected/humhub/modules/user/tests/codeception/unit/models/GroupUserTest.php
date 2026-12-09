<?php

declare(strict_types=1);

namespace tests\codeception\unit\models;

use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use yii\db\ActiveQuery;

class GroupUserTest extends HumHubDbTestCase
{
    public function testReturnTableName(): void
    {
        $this->assertEquals('group_user', GroupUser::tableName());
    }

    public function testReturnArrayOfRules(): void
    {
        $model = new GroupUser();
        $this->assertIsArray($model->rules());
    }

    public function testReturnScenarios(): void
    {
        $model = new GroupUser();
        $scenarios = $model->scenarios();
        $this->assertIsArray($scenarios);
        $this->assertArrayHasKey(GroupUser::SCENARIO_REGISTRATION, $scenarios);
        $this->assertEquals(['group_id'], $scenarios[GroupUser::SCENARIO_REGISTRATION]);
    }

    public function testReturnArrayOfAttributeLabels(): void
    {
        $model = new GroupUser();
        $this->assertIsArray($model->attributeLabels());
    }

    public function testReturnGroupRelationship(): void
    {
        $model = new GroupUser();
        $this->assertInstanceOf(ActiveQuery::class, $model->getGroup());
    }

    public function testReturnUserRelationship(): void
    {
        $model = new GroupUser();
        $this->assertInstanceOf(ActiveQuery::class, $model->getUser());
    }

    public function testValidateGroupId(): void
    {
        $model = new GroupUser();
        $model->scenario = GroupUser::SCENARIO_REGISTRATION;
        $model->load([
            'group_id' => 88,
        ], '');

        $model->validate();
        $this->assertTrue($model->hasErrors());

        $model->load([
            'group_id' => Group::findOne(['name' => 'Users'])->id,
        ], '');

        $this->assertTrue($model->validate());
    }

    public function testCreateNewUserGroup(): void
    {
        $model = new GroupUser();
        $model->load([
            'user_id' => User::findOne(['username' => 'User3'])->id,
            'group_id' => Group::findOne(['name' => 'Users'])->id,
        ], '');
        $this->assertTrue($model->validate());
        $this->assertFalse($model->hasErrors());
        $this->assertTrue($model->save());
    }
}
