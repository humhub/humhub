<?php

namespace tests\codeception\unit\models;

use humhub\modules\user\models\GroupPermission;
use tests\codeception\_support\HumHubDbTestCase;

class GroupPermissionTest extends HumHubDbTestCase
{
    public function testReturnTableName()
    {
        $this->assertEquals('group_permission', GroupPermission::tableName());
    }

    public function testReturnArrayOfRules()
    {
        $model = new GroupPermission();
        $this->assertIsArray($model->rules());
    }

    public function testReturnArrayOfAttributeLabels()
    {
        $model = new GroupPermission();
        $this->assertIsArray($model->attributeLabels());
    }
}
