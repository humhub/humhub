<?php

declare(strict_types=1);

namespace tests\codeception\unit\models;

use humhub\modules\user\models\fieldtype\BaseType;
use humhub\modules\user\models\fieldtype\Number;
use humhub\modules\user\models\fieldtype\Select;
use humhub\modules\user\models\fieldtype\Template;
use humhub\modules\user\models\fieldtype\Text;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Twig\Sandbox\SecurityNotAllowedFilterError;
use Yii;
use yii\db\ActiveQuery;
use yii\helpers\Json;

class ProfileFieldModelTest extends HumHubDbTestCase
{
    /**
     * The id the form sends for a field type
     */
    private static function typeId(string $class): int
    {
        return (new BaseType())->getFieldTypeId($class);
    }

    public function testReturnTableName(): void
    {
        $this->assertEquals('profile_field', ProfileField::tableName());
    }

    public function testReturnArrayOfRules(): void
    {
        $model = new ProfileField();
        $this->assertIsArray($model->rules());
    }

    public function testReturnCategoryRelationship(): void
    {
        $model = new ProfileField();
        $this->assertInstanceOf(ActiveQuery::class, $model->getCategory());
    }

    public function testReturnArrayOfAttributeLabels(): void
    {
        $model = new ProfileField();
        $this->assertIsArray($model->attributeLabels());
    }

    public function testReturnArrayOfFormDefinition(): void
    {
        $model = new ProfileField();
        $this->assertIsArray($model->getFormDefinition());
    }

    public function testReturnFieldType(): void
    {
        $validParams = [
            'profile_field_category_id' => 1,
            'fieldTypeId' => self::typeId(Text::class),
            'internal_name' => 'uniquename',
            'title' => 'Unique Title',
            'sort_order' => 900,
        ];
        $model = new ProfileField();

        $model->load(array_merge($validParams, ['fieldTypeId' => '']), '');
        $this->assertNull($model->getFieldType());

        $model->load($validParams, '');
        $fieldType = new Text();
        $fieldType->setProfileField($model);
        $this->assertEquals($fieldType, $model->getFieldType());
    }

    public function testFormSendsTheIdOfTheFieldTypeNotItsClass(): void
    {
        $model = new ProfileField();
        $model->load(['field_type_class' => Text::class], '');
        $this->assertEmpty($model->field_type_class);

        $model->load(['fieldTypeId' => self::typeId(Select::class)], '');
        $this->assertSame(Select::class, $model->field_type_class);
        $this->assertSame(self::typeId(Select::class), $model->fieldTypeId);

        $element = $model->getFormDefinition()['ProfileField']['elements']['fieldTypeId'];
        $this->assertSame('Select List', $element['items'][self::typeId(Select::class)]);
        $this->assertSame(
            'humhub_modules_user_models_fieldtype_Select',
            $element['htmlOptions']['options'][self::typeId(Select::class)]['data-settings-class'],
        );
    }

    public function testCheckInternalNameForNewRecord(): void
    {
        $validParams = [
            'profile_field_category_id' => 1,
            'fieldTypeId' => self::typeId(Text::class),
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

    public function testCheckInternalNameForExistingRecord(): void
    {
        $validParams = [
            'profile_field_category_id' => 1,
            'fieldTypeId' => self::typeId(Text::class),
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

    public function testCheckTypeForNewRecord(): void
    {
        $validParams = [
            'profile_field_category_id' => 1,
            'fieldTypeId' => self::typeId(Text::class),
            'internal_name' => 'uniquename',
            'title' => 'Unique Title',
            'sort_order' => 900,
        ];
        $model = new ProfileField();
        $model->load(array_merge($validParams, ['fieldTypeId' => 999]), '');
        $model->validate();
        $this->assertTrue($model->hasErrors());

        $model->load($validParams, '');
        $model->validate();
        $this->assertFalse($model->hasErrors());
    }

    public function testCheckTypeForExistingRecord(): void
    {
        $validParams = [
            'profile_field_category_id' => 1,
            'fieldTypeId' => self::typeId(Text::class),
            'internal_name' => 'firstname',
            'title' => 'Unique Title',
            'sort_order' => 900,
        ];

        $model = ProfileField::findOne(['internal_name' => 'firstname']);
        $model->load(array_merge($validParams, ['fieldTypeId' => self::typeId(Number::class)]), '');
        $model->validate();
        $this->assertTrue($model->hasErrors());

        $definition = $model->getFormDefinition();
        $this->assertTrue($definition['ProfileField']['elements']['fieldTypeId']['readonly']);

        $model->load($validParams, '');
        $model->validate();
        $this->assertFalse($model->hasErrors());
    }

    public function testReturnUserValue(): void
    {
        $model = ProfileField::findOne(['internal_name' => 'firstname']);
        $user = User::findOne(['username' => 'Admin']);
        $this->assertEquals('Admin', $model->getUserValue($user));
    }

    public function testReturnTranslationCategory(): void
    {
        $model = ProfileField::findOne(['internal_name' => 'firstname']);
        $this->assertEquals('UserModule.profile', $model->getTranslationCategory());

        $model->load(['translation_category' => 'Category'], '');
        $this->assertEquals('Category', $model->getTranslationCategory());
    }

    public function testPreventToDeleteSystemFieldType(): void
    {
        $model = ProfileField::findOne(['internal_name' => 'firstname']);
        $this->assertFalse($model->delete());

        $validParams = [
            'profile_field_category_id' => 1,
            'fieldTypeId' => self::typeId(Text::class),
            'internal_name' => 'uniquename',
            'title' => 'Unique Title',
            'sort_order' => 900,
        ];
        $model = new ProfileField();
        $model->load($validParams, '');
        $this->assertTrue($model->save());
        $this->assertEquals(1, $model->delete());
    }

    public function testTemplateFieldUsesHiddenSourceFields(): void
    {
        $user = User::findOne(['username' => 'Admin']);

        $createTemplate = static function (string $template): ProfileField {
            $field = new ProfileField();
            $field->load([
                'profile_field_category_id' => 1,
                'fieldTypeId' => self::typeId(Template::class),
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

    public function testTemplateFieldSandbox(): void
    {
        $user = User::findOne(['username' => 'Admin']);

        $field = new ProfileField();
        $field->load([
            'profile_field_category_id' => 1,
            'fieldTypeId' => self::typeId(Template::class),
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
        try {
            ProfileField::findOne($field->id)->getUserValue($user);
            $this->fail('The raw filter must not be allowed by default');
        } catch (SecurityNotAllowedFilterError) {
        }

        $module = Yii::$app->getModule('user');
        $allowedFilters = $module->profileFieldTemplateAllowedFilters;
        $module->profileFieldTemplateAllowedFilters = ['raw'];
        try {
            $this->assertEquals('Admin', ProfileField::findOne($field->id)->getUserValue($user));
        } finally {
            $module->profileFieldTemplateAllowedFilters = $allowedFilters;
        }
    }
}
