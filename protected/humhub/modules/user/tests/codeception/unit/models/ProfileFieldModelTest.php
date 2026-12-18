<?php

namespace tests\codeception\unit\models;

use humhub\modules\user\models\fieldtype\CheckboxList;
use humhub\modules\user\models\fieldtype\Number;
use humhub\modules\user\models\fieldtype\Template;
use humhub\modules\user\models\fieldtype\Text;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\ProfileFieldCategory;
use humhub\modules\user\models\User;
use humhub\tests\codeception\_support\AutoloadProbe;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\DynamicModel;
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

    public function testTextFieldLinkPrefix()
    {
        $field = ProfileField::findOne(['internal_name' => 'url']);
        $user = User::findOne(['username' => 'Admin']);

        $cases = [
            ['tel:', '', '+49 89 123456', '+49 89 123456', 'tel:+4989123456'],
            ['tel://', '', '+49 89 123456', '+49 89 123456', 'tel:+4989123456'],
            ['tel:', '', 'tel:+49 89 123456', 'tel:+49 89 123456', 'tel:+4989123456'],
            ['tel:', '', 'tel://+49 89 123456', 'tel://+49 89 123456', 'tel:+4989123456'],
            ['tel://', '', 'tel:+49 89 123456', 'tel:+49 89 123456', 'tel:+4989123456'],
            ['https://', '', 'www.example.com', 'www.example.com', 'https://www.example.com'],
            ['https://', '', 'https://www.example.com', 'https://www.example.com', 'https://www.example.com'],
            ['https://', Text::VALIDATOR_URL, 'www.example.com', 'https://www.example.com', 'https://www.example.com'],
            ['', Text::VALIDATOR_URL, 'https://www.example.com', 'https://www.example.com', 'https://www.example.com'],
            ['', Text::VALIDATOR_EMAIL, 'user@example.com', 'user@example.com', 'mailto:user@example.com'],
            ['mailto:', '', 'user@example.com', 'user@example.com', 'mailto:user@example.com'],
            ['mailto:', Text::VALIDATOR_EMAIL, 'user@example.com', 'user@example.com', 'mailto:user@example.com'],
        ];

        foreach ($cases as [$prefix, $validator, $input, $storedValue, $href]) {
            $field->fieldType->linkPrefix = $prefix;
            $field->fieldType->validator = $validator;

            $model = DynamicModel::validateData(['url' => $input], $field->fieldType->getFieldRules());
            $this->assertFalse($model->hasErrors(), $prefix . ' ' . $input);
            $this->assertSame($storedValue, $model->url);

            $user->profile->url = $model->url;
            $this->assertSame($storedValue, $field->getUserValue($user));
            $this->assertSame('<a href="' . $href . '">' . $storedValue . '</a>', $field->getUserValue($user, false));
        }

        $field->fieldType->linkPrefix = 'tel:';
        $field->fieldType->validator = '';
        $user->profile->url = '';
        $this->assertSame('', $field->getUserValue($user, false));

        $field->fieldType->validator = Text::VALIDATOR_URL;
        $model = DynamicModel::validateData(['url' => '+49 89 123456'], $field->fieldType->getFieldRules());
        $this->assertTrue($model->hasErrors('url'));
    }

    public function testCheckboxListUserValueOfSubmittedValues()
    {
        $field = new ProfileField();
        $field->load([
            'profile_field_category_id' => 1,
            'field_type_class' => CheckboxList::class,
            'internal_name' => 'checkbox_list_test',
            'title' => 'Checkbox list test',
            'sort_order' => 900,
            'visible' => 1,
        ], '');
        $field->field_type_config = Json::encode(['options' => "a=>Option A\nb=>Option B\nc=>Option C"]);
        $this->assertTrue($field->save());
        // Adds the column to the profile table
        $this->assertTrue($field->fieldType->save());

        try {
            $user = User::findOne(['username' => 'Admin']);
            $field = ProfileField::findOne($field->id);

            // Stored value
            $user->profile->checkbox_list_test = "a\nc";
            $this->assertEquals("a\nc", $field->getUserValue($user));
            $this->assertEquals('Option A, Option C', $field->getUserValue($user, false));

            // Value after the profile form was rendered (HForm) or submitted, before the profile is saved
            $user->profile->checkbox_list_test = ['a', 'c'];
            $this->assertEquals("a\nc", $field->getUserValue($user));
            $this->assertEquals("a\nc", $field->getUserValue($user, true, false));
            $this->assertEquals('Option A, Option C', $field->getUserValue($user, false));

            // Empty stored value after the form was rendered, and nothing ticked
            $user->profile->checkbox_list_test = [''];
            $this->assertSame('', $field->getUserValue($user));
            $user->profile->checkbox_list_test = [];
            $this->assertSame('', $field->getUserValue($user));
        } finally {
            // Drops the column again: schema changes are not rolled back with the test's transaction
            $field->delete();
            Yii::$app->db->getSchema()->refresh();
        }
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

    public function testTemplateFieldUsesHiddenSourceFields()
    {
        $user = User::findOne(['username' => 'Admin']);

        $createTemplate = static function (string $template): ProfileField {
            $field = new ProfileField();
            $field->load([
                'profile_field_category_id' => 1,
                'field_type_class' => Template::class,
                'internal_name' => 'template_test',
                'title' => 'Template test',
                'sort_order' => 900,
                'visible' => 1,
            ], '');
            // Not a safe attribute, so it can't be mass-assigned
            $field->field_type_config = Json::encode(['template' => $template]);
            self::assertTrue($field->save());

            return $field;
        };

        $field = $createTemplate('{% if firstname and lastname %}{{ firstname }} {{ lastname }}{% endif %}');
        $this->assertEquals('Admin Tester', $field->getUserValue($user));

        // Hidden source fields must still be available to the template
        ProfileField::updateAll(['visible' => 0], ['internal_name' => ['firstname', 'lastname']]);
        $this->assertEquals('Admin Tester', ProfileField::findOne($field->id)->getUserValue($user));

        // Empty source fields stay undefined, so a condition can detect them
        $user->profile->lastname = '';
        $this->assertEquals('', ProfileField::findOne($field->id)->getUserValue($user));
    }

    public function testTemplateFieldSandbox()
    {
        $user = User::findOne(['username' => 'Admin']);

        $field = new ProfileField();
        $field->load([
            'profile_field_category_id' => 1,
            'field_type_class' => Template::class,
            'internal_name' => 'template_test',
            'title' => 'Template test',
            'sort_order' => 900,
            'visible' => 1,
        ], '');
        $field->field_type_config = Json::encode(['template' => '{{ range(1, 3)|join(\', \') }}{% for c in firstname|split(\'\') %}{{ c|upper }}{% endfor %}']);
        $this->assertTrue($field->save());
        $this->assertEquals('1, 2, 3ADMIN', $field->getUserValue($user));

        // Profile field values must stay HTML encoded
        $field->field_type_config = Json::encode(['template' => '{{ firstname|raw }}']);
        $this->assertTrue($field->save());
        // Not allowed by default: the field shows nothing instead of breaking the page
        $this->assertSame('', ProfileField::findOne($field->id)->getUserValue($user));

        $module = Yii::$app->getModule('user');
        $allowedFilters = $module->profileFieldTemplateAllowedFilters;
        $module->profileFieldTemplateAllowedFilters = ['raw'];
        try {
            $this->assertEquals('Admin', ProfileField::findOne($field->id)->getUserValue($user));
        } finally {
            $module->profileFieldTemplateAllowedFilters = $allowedFilters;
        }
    }

    public function testTextFieldLink(): void
    {
        $user = User::findOne(['username' => 'Admin']);
        $link = function (array $config, string $value) use ($user): string {
            $field = ProfileField::findOne(['internal_name' => 'url']);
            $field->field_type_config = Json::encode($config);
            $user->profile->url = $value;
            return $field->getUserValue($user, false);
        };

        // Without the URL validator, the Link Prefix is part of the link, not of the value
        $tel = ['validator' => '', 'linkPrefix' => 'tel:'];
        $this->assertEquals('<a href="tel:+49301234">+49301234</a>', $link($tel, '+49301234'));
        $this->assertEquals('<a href="tel:+49301234">tel:+49301234</a>', $link($tel, 'tel:+49301234'));
        $this->assertEquals('<a href="tel:javascript:alert(1)">javascript:alert(1)</a>', $link($tel, 'javascript:alert(1)'));

        // The URL validator saves the value with the Link Prefix, an http(s) URL is never prefixed again
        $url = ['validator' => Text::VALIDATOR_URL, 'linkPrefix' => 'https://'];
        $this->assertEquals('<a href="https://www.humhub.org">https://www.humhub.org</a>', $link($url, 'https://www.humhub.org'));
        $this->assertEquals('<a href="http://www.humhub.org">http://www.humhub.org</a>', $link($url, 'http://www.humhub.org'));

        // A value that was not validated, e.g. saved before the validator was set, is only linked as http(s) URL
        $url = ['validator' => Text::VALIDATOR_URL, 'linkPrefix' => ''];
        $this->assertEquals('<a href="https://www.humhub.org">https://www.humhub.org</a>', $link($url, 'https://www.humhub.org'));
        $this->assertEquals('javascript:alert(1)', $link($url, 'javascript:alert(1)'));
        $this->assertEquals(' javascript:alert(1)', $link(['validator' => '', 'linkPrefix' => ' '], ' javascript:alert(1)'));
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
