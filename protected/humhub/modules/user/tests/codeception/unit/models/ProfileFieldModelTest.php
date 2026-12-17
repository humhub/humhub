<?php

namespace tests\codeception\unit\models;

use humhub\modules\user\models\fieldtype\Number;
use humhub\modules\user\models\fieldtype\Template;
use humhub\modules\user\models\fieldtype\Text;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\ProfileFieldCategory;
use humhub\modules\user\models\User;
use humhub\tests\codeception\_support\AutoloadProbe;
use tests\codeception\_support\HumHubDbTestCase;
use yii\db\ActiveQuery;
use yii\helpers\Json;

class ProfileFieldModelTest extends HumHubDbTestCase
{
    public function testReturnTableName()
    {
        $this->assertEquals('profile_field', ProfileField::tableName());
    }

    public function testReturnArrayOfRules()
    {
        $model = new ProfileField();
        $this->assertTrue(is_array($model->rules()));
    }

    public function testReturnCategoryRelationship()
    {
        $model = new ProfileField();
        $this->assertTrue($model->getCategory() instanceof ActiveQuery);
    }

    public function testReturnArrayOfAttributeLabels()
    {
        $model = new ProfileField();
        $this->assertTrue(is_array($model->attributeLabels()));
    }

    public function testReturnArrayOfFormDefinition()
    {
        $model = new ProfileField();
        $this->assertTrue(is_array($model->getFormDefinition()));
    }

    public function testReturnFieldType()
    {
        $validParams = [
            'profile_field_category_id' => 1,
            'field_type_class' => Text::class,
            'internal_name' => 'uniquename',
            'title' => 'Unique Title',
            'sort_order' => 900,
        ];
        $model = new ProfileField();

        $model->load(array_merge($validParams, ['field_type_class' => '']), '');
        $this->assertNull($model->getFieldType());

        $model->load($validParams, '');
        $fieldType = new Text();
        $fieldType->setProfileField($model);
        $this->assertEquals($fieldType, $model->getFieldType());
    }

    public function testCheckInternalNameForNewRecord()
    {
        $validParams = [
            'profile_field_category_id' => 1,
            'field_type_class' => Text::class,
            'internal_name' => 'uniquename',
            'title' => 'Unique Title',
            'sort_order' => 900,
        ];
        $model = new ProfileField();
        $notValidParams = array_merge($validParams, ['internal_name' => 'firstname']);
        $model->load($notValidParams, '');
        $model->validate();
        $this->assertTrue($model->hasErrors());

        $notValidParams = array_merge($validParams, ['internal_name' => 'firstName']);
        $model->load($notValidParams, '');
        $model->validate();
        $this->assertTrue($model->hasErrors());

        $model->load($validParams, '');
        $model->validate();
        $this->assertFalse($model->hasErrors());
    }

    public function testCheckInternalNameForExistingRecord()
    {
        $validParams = [
            'profile_field_category_id' => 1,
            'field_type_class' => Text::class,
            'internal_name' => 'firstname',
            'title' => 'Unique Title',
            'sort_order' => 900,
        ];

        $model = ProfileField::findOne(['internal_name' => 'firstname']);
        $model->load(array_merge($validParams, ['internal_name' => 'uniquename']), '');
        $model->validate();
        $this->assertTrue($model->hasErrors());

        $definition = $model->getFormDefinition();
        $this->assertTrue($definition['ProfileField']['elements']['internal_name']['readonly']);

        $model->load($validParams, '');
        $model->validate();
        $this->assertFalse($model->hasErrors());
    }

    public function testCheckTypeForNewRecord()
    {
        $validParams = [
            'profile_field_category_id' => 1,
            'field_type_class' => Text::class,
            'internal_name' => 'uniquename',
            'title' => 'Unique Title',
            'sort_order' => 900,
        ];
        $model = new ProfileField();
        $model->load(array_merge($validParams, ['field_type_class' => 'UnknownClassName']), '');
        $model->validate();
        $this->assertTrue($model->hasErrors());

        $model->load($validParams, '');
        $model->validate();
        $this->assertFalse($model->hasErrors());
    }

    public function testCheckTypeForExistingRecord()
    {
        $validParams = [
            'profile_field_category_id' => 1,
            'field_type_class' => Text::class,
            'internal_name' => 'firstname',
            'title' => 'Unique Title',
            'sort_order' => 900,
        ];

        $model = ProfileField::findOne(['internal_name' => 'firstname']);
        $model->load(array_merge($validParams, ['field_type_class' => Number::class]), '');
        $model->validate();
        $this->assertTrue($model->hasErrors());

        $definition = $model->getFormDefinition();
        $this->assertTrue($definition['ProfileField']['elements']['field_type_class']['readonly']);

        $model->load($validParams, '');
        $model->validate();
        $this->assertFalse($model->hasErrors());
    }

    public function testReturnUserValue()
    {
        $model = ProfileField::findOne(['internal_name' => 'firstname']);
        $user = User::findOne(['username' => 'Admin']);
        $this->assertEquals('Admin', $model->getUserValue($user));
    }

    public function testReturnTranslationCategory()
    {
        $model = ProfileField::findOne(['internal_name' => 'firstname']);
        $this->assertEquals('UserModule.profile', $model->getTranslationCategory());

        $model->load(['translation_category' => 'Category'], '');
        $this->assertEquals('Category', $model->getTranslationCategory());
    }

    public function testTranslationCategoryMustNotBeAPath()
    {
        foreach (['../../tests/c3', 'UserModule.../base', 'base/base', 'base\\base'] as $category) {
            $field = new ProfileField(['translation_category' => $category]);
            $this->assertFalse($field->validate(['translation_category']), $category);

            $fieldCategory = new ProfileFieldCategory(['translation_category' => $category]);
            $this->assertFalse($fieldCategory->validate(['translation_category']), $category);
        }

        $fieldCategory = new ProfileFieldCategory(['translation_category' => 'UserModule.profile']);
        $this->assertTrue($fieldCategory->validate(['translation_category']));
    }

    public function testPreventToDeleteSystemFieldType()
    {
        $model = ProfileField::findOne(['internal_name' => 'firstname']);
        $this->assertFalse($model->delete());

        $validParams = [
            'profile_field_category_id' => 1,
            'field_type_class' => Text::class,
            'internal_name' => 'uniquename',
            'title' => 'Unique Title',
            'sort_order' => 900,
        ];
        $model = new ProfileField();
        $model->load($validParams, '');
        $this->assertTrue($model->save());
        $this->assertEquals(1, $model->delete());
    }

    public function testTemplateFieldSandboxDeniesConstantTest()
    {
        $user = User::findOne(['username' => 'Admin']);
        $field = $this->createTemplateField('{% if firstname is defined and firstname is not empty %}{{ firstname }}{% endif %}');
        $this->assertEquals('Admin', $field->getUserValue($user));

        // The "constant" test would load the class of a class constant through the autoloader
        $class = AutoloadProbe::class;
        $this->assertFalse(class_exists($class, false), 'Precondition: the class is not loaded yet');
        // Backslashes are escaped in a Twig string
        $field = $this->createTemplateField('{% if 1 is constant(\'' . addslashes($class) . '::X\') %}x{% endif %}');
        // Not allowed: the field shows nothing instead of breaking the page
        $this->assertSame('', $field->getUserValue($user));
        $this->assertFalse(class_exists($class, false), 'The class of the constant was loaded');

        // An invalid template (syntax error) shows nothing as well
        $field = $this->createTemplateField('{% if %}');
        $this->assertSame('', $field->getUserValue($user));
    }

    public function testTemplateFieldOutputIsPurified()
    {
        $user = User::findOne(['username' => 'Admin']);
        $field = $this->createTemplateField('<script>alert(1)</script><b onclick="alert(2)">{{ firstname }}</b>');

        $this->assertEquals('<b>Admin</b>', $field->getUserValue($user));
        $this->assertEquals('<script>alert(1)</script><b onclick="alert(2)">Admin</b>', $field->getUserValue($user, true, false));
    }

    private function createTemplateField(string $template): ProfileField
    {
        $field = ProfileField::findOne(['internal_name' => 'template_test']) ?? new ProfileField();
        $field->load([
            'profile_field_category_id' => 1,
            'field_type_class' => Template::class,
            'internal_name' => 'template_test',
            'title' => 'Template test',
            'sort_order' => 900,
            'visible' => 1,
        ], '');
        $field->field_type_config = Json::encode(['template' => $template]);
        $this->assertTrue($field->save());

        return ProfileField::findOne($field->id);
    }
}
