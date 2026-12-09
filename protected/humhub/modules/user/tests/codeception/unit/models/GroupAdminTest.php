<?php

declare(strict_types=1);

namespace tests\codeception\unit\models;

use humhub\modules\user\models\GroupAdmin;
use tests\codeception\_support\HumHubDbTestCase;
use yii\db\ActiveQuery;

class GroupAdminTest extends HumHubDbTestCase
{
    public function testReturnTableName(): void
    {
        $this->assertEquals('group_admin', GroupAdmin::tableName());
    }

    public function testReturnArrayOfRules(): void
    {
        $model = new GroupAdmin();
        $this->assertIsArray($model->rules());
    }

    public function testReturnArrayOfAttributeLabels(): void
    {
        $model = new GroupAdmin();
        $this->assertIsArray($model->attributeLabels());
    }

    public function testReturnGroupRelationship(): void
    {
        $model = new GroupAdmin();
        $this->assertInstanceOf(ActiveQuery::class, $model->getGroup());
    }

    public function testReturnUserRelationship(): void
    {
        $model = new GroupAdmin();
        $this->assertInstanceOf(ActiveQuery::class, $model->getUser());
    }
}
