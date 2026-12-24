<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace admin\functional;

use admin\FunctionalTester;
use humhub\modules\user\models\fieldtype\Text;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\ProfileField;
use humhub\tests\codeception\_support\AutoloadProbe;
use PHPUnit\Framework\Assert;
use yii\helpers\Url;

class ProfileFieldDeleteCest
{
    public function testDeleteField(FunctionalTester $I): void
    {
        $I->wantTo('delete a profile field');

        $field = $this->createField();
        $I->amAdmin();
        $I->sendAjaxPostRequest(Url::to(['/admin/user-profile/edit-field', 'id' => $field->id]), ['delete' => '']);
        $I->dontSeeRecord(ProfileField::class, ['id' => $field->id]);
        Assert::assertFalse(Profile::columnExists('sample_field'));
    }

    public function testDeleteFieldWithPostedValues(FunctionalTester $I): void
    {
        $I->wantTo('ensure the delete button deletes the stored field, not posted values');

        $field = $this->createField();
        $I->amAdmin();
        $I->sendAjaxPostRequest(Url::to(['/admin/user-profile/edit-field', 'id' => $field->id]), [
            'delete' => '',
            'ProfileField' => ['internal_name' => 'lastname'],
        ]);
        $I->dontSeeRecord(ProfileField::class, ['id' => $field->id]);
        Assert::assertFalse(Profile::columnExists('sample_field'));
        Assert::assertTrue(Profile::columnExists('lastname'));
    }

    public function testDenyDeleteOfUnsavedField(FunctionalTester $I): void
    {
        $I->wantTo('ensure the delete button without a stored field drops no column and loads no posted class');

        // ::class does not load the class, so it must still be unknown after the requests
        $class = AutoloadProbe::class;
        Assert::assertFalse(class_exists($class, false), 'Precondition: the class is not loaded yet');

        $I->amAdmin();
        $I->sendAjaxPostRequest(Url::to(['/admin/user-profile/edit-field']), [
            'delete' => '',
            'ProfileField' => ['internal_name' => 'firstname', 'field_type_class' => Text::class],
        ]);
        $I->seeResponseCodeIs(404);
        Assert::assertTrue(Profile::columnExists('firstname'));

        $I->sendAjaxPostRequest(Url::to(['/admin/user-profile/edit-field']), [
            'delete' => '',
            'ProfileField' => ['internal_name' => 'sample_field', 'field_type_class' => $class],
        ]);
        $I->seeResponseCodeIs(404);
        Assert::assertFalse(class_exists($class, false), 'The posted class name was loaded');
    }

    public function testDenyDeleteOfSystemField(FunctionalTester $I): void
    {
        $I->wantTo('ensure a system profile field cannot be deleted');

        $field = ProfileField::findOne(['internal_name' => 'firstname']);
        $field->updateAttributes(['is_system' => 1]);

        $I->amAdmin();
        $I->sendAjaxPostRequest(Url::to(['/admin/user-profile/edit-field', 'id' => $field->id]), ['delete' => '']);
        $I->seeResponseCodeIs(404);
        $I->seeRecord(ProfileField::class, ['id' => $field->id]);
        Assert::assertTrue(Profile::columnExists('firstname'));
    }

    private function createField(): ProfileField
    {
        $field = new ProfileField([
            'profile_field_category_id' => 1,
            'field_type_class' => Text::class,
            'internal_name' => 'sample_field',
            'title' => 'Sample field',
            'sort_order' => 1000,
        ]);
        Assert::assertTrue($field->save());
        Assert::assertTrue($field->fieldType->save());
        Assert::assertTrue(Profile::columnExists('sample_field'));

        return $field;
    }
}
