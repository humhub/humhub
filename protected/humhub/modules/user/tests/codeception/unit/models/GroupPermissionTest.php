<?php

declare(strict_types=1);

namespace tests\codeception\unit\models;

use humhub\modules\user\models\GroupPermission;
use tests\codeception\_support\HumHubDbTestCase;

class GroupPermissionTest extends HumHubDbTestCase
{
    public function testReturnTableName(): void
    {
        $this->assertEquals('group_permission', GroupPermission::tableName());
    }

    public function testReturnArrayOfRules(): void
    {
        $model = new GroupPermission();
        $this->assertIsArray($model->rules());
    }

    public function testReturnArrayOfAttributeLabels(): void
    {
        $model = new GroupPermission();
        $this->assertIsArray($model->attributeLabels());
    }
}
