<?php

namespace tests\codeception\unit\models;

use humhub\modules\user\models\Profile;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\ProfileFieldCategory;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class ProfileModelTest extends HumHubDbTestCase
{
    public function testReturnTableName(): void
    {
        $this->assertEquals('profile', Profile::tableName());
    }

    public function testReturnScenarios(): void
    {
        $model = new Profile();
        $scenarios = $model->scenarios();
        $this->assertArrayHasKey(Profile::SCENARIO_EDIT_ADMIN, $scenarios);
        $this->assertArrayHasKey(Profile::SCENARIO_REGISTRATION, $scenarios);
        $this->assertArrayHasKey(Profile::SCENARIO_EDIT_PROFILE, $scenarios);
    }

    public function testReturnArrayOfAttributeLabels(): void
    {
        $model = new Profile();
        $this->assertIsArray($model->attributeLabels());
    }

    public function testReturnArrayOfFormDefinition(): void
    {
        $model = new Profile();
        $this->assertIsArray($model->getFormDefinition());
    }

    public function testReturnArrayOfProfileFieldCategories(): void
    {
        $categories = ProfileFieldCategory::find()->all();

        $profile = User::findOne(['username' => 'Admin'])->profile;
        $profile->mobile = '11111111';
        $profile->url = 'http://test-url.com';
        $profile->save();
        $this->assertIsArray($profile->getProfileFieldCategories());

        $this->assertCount(count($categories), $profile->getProfileFieldCategories());
    }
}
