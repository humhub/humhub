<?php

declare(strict_types=1);

namespace tests\codeception\unit\models;

use humhub\modules\user\models\ProfileFieldCategory;
use tests\codeception\_support\HumHubDbTestCase;

class ProfileFieldCategoryModelTest extends HumHubDbTestCase
{
    public function testReturnTableName(): void
    {
        $this->assertEquals('profile_field_category', ProfileFieldCategory::tableName());
    }

    public function testReturnArrayOfRules(): void
    {
        $model = new ProfileFieldCategory();
        $this->assertIsArray($model->rules());
    }

    public function testReturnArrayOfAttributeLabels(): void
    {
        $model = new ProfileFieldCategory();
        $this->assertIsArray($model->attributeLabels());
    }

    public function testReturnTranslationCategory(): void
    {
        $model = ProfileFieldCategory::findOne(['title' => 'General']);
        $this->assertEquals('UserModule.profile', $model->getTranslationCategory());

        $model->load(['translation_category' => 'translation_category'], '');
        $this->assertEquals('translation_category', $model->getTranslationCategory());
    }

    public function testPreventToDeleteSystemFieldType(): void
    {
        $model = ProfileFieldCategory::findOne(['title' => 'General']);
        $this->assertFalse($model->delete());

        $validParams = [
            'title' => 'Hobbies',
            'sort_order' => 500,
        ];
        $model = new ProfileFieldCategory();
        $model->load($validParams, '');
        $this->assertTrue($model->save());
        $this->assertEquals(1, $model->delete());
    }
}
