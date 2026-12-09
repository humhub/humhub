<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2016 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\models;

use humhub\components\ActiveRecord;
use humhub\helpers\DataTypeHelper;
use humhub\modules\user\models\fieldtype\BaseType;
use Yii;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "profile_field".
 *
 * @property int $id
 * @property int $profile_field_category_id
 * @property string $module_id
 * @property string $field_type_class
 * @property int|null $fieldTypeId the field type as forms send it, see {@see BaseType::getFieldTypeId()}
 * @property string $field_type_config
 * @property string $internal_name
 * @property string $title
 * @property string $description
 * @property int $sort_order
 * @property int $required
 * @property int $show_at_registration
 * @property int $editable
 * @property int $visible
 * @property string $created_at
 * @property int $created_by
 * @property string $updated_at
 * @property int $updated_by
 * @property string $ldap_attribute
 * @property string $translation_category
 * @property int $is_system
 * @property int $searchable
 * @property int $directory_filter
 *
 * @property-read BaseType $fieldType
 */
class ProfileField extends ActiveRecord
{
    /**
     * The purpose of the fields the installation creates, by internal name: the `autocomplete` of their input,
     * for the browser's autofill and assistive technology (WCAG 1.3.5)
     *
     * @since 1.20
     */
    public const AUTOCOMPLETE = [
        'firstname' => 'given-name',
        'lastname' => 'family-name',
        'title' => 'organization-title',
        'gender' => 'sex',
        'street' => 'address-line1',
        'zip' => 'postal-code',
        'city' => 'address-level2',
        'state' => 'address-level1',
        'country' => 'country',
        'birthday' => 'bday',
        'phone_private' => 'home tel',
        'phone_work' => 'work tel',
        'mobile' => 'mobile tel',
        'fax' => 'fax tel',
        'url' => 'url',
    ];

    /**
     * Field Type Instance
     */
    private ?BaseType $_fieldType = null;

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'profile_field';
    }

    /**
     * @return array validation rules for model attributes.
     */
    public function rules(): array
    {
        return [
            [['profile_field_category_id', 'internal_name', 'title', 'sort_order'], 'required'],
            // A form sends the id of the field type, not its class name
            ['fieldTypeId', 'required', 'when' => fn() => $this->isNewRecord],
            [['profile_field_category_id', 'required', 'editable', 'searchable', 'show_at_registration', 'visible', 'sort_order', 'directory_filter'], 'integer'],
            [['module_id', 'title'], 'string', 'max' => 255],
            ['!field_type_class', 'string', 'max' => 255],
            ['internal_name', 'string', 'max' => 100],
            [['ldap_attribute', 'translation_category'], 'string', 'max' => 255],
            [['translation_category'], 'validateTranslationCategory'],
            [['translation_category'], 'match', 'not' => true, 'pattern' => '#\.\.|[/\\\\]#'],
            ['internal_name', 'checkInternalName'],
            ['internal_name', 'match', 'not' => true, 'pattern' => '/[^a-zA-Z0-9_]/', 'message' => Yii::t('UserModule.profile', 'Only alphanumeric characters allowed!')],
            ['internal_name', 'match', 'pattern' => '/[a-zA-Z]/', 'message' => Yii::t('UserModule.profile', 'Must contain at least one character.')],
            ['fieldTypeId', 'checkType'],
            [['description'], 'safe'],
        ];
    }

    public function validateTranslationCategory($attribute)
    {
        try {
            Yii::$app->i18n->getMessageSource($this->translation_category);
        } catch (InvalidConfigException $e) {
            $this->addError($attribute, $e->getMessage());
        }
    }

    /**
     * @return ActiveQuery
     */
    public function getCategory()
    {
        return $this->hasOne(ProfileFieldCategory::class, ['id' => 'profile_field_category_id']);
    }

    /**
     * @return array customized attribute labels (name=>label)
     */
    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('UserModule.profile', 'ID'),
            'profile_field_category_id' => Yii::t('UserModule.profile', 'Profile Field Category'),
            'module_id' => Yii::t('UserModule.profile', 'Module'),
            'field_type_class' => Yii::t('UserModule.profile', 'Fieldtype'),
            'fieldTypeId' => Yii::t('UserModule.profile', 'Fieldtype'),
            'field_type_config' => Yii::t('UserModule.profile', 'Type Config'),
            'internal_name' => Yii::t('UserModule.profile', 'Internal Name'),
            'visible' => Yii::t('UserModule.profile', 'Visible'),
            'editable' => Yii::t('UserModule.profile', 'Editable'),
            'ldap_attribute' => Yii::t('UserModule.profile', 'LDAP Attribute'),
            'show_at_registration' => Yii::t('UserModule.profile', 'Show at registration'),
            'translation_category' => Yii::t('UserModule.profile', 'Translation Category ID'),
            'required' => Yii::t('UserModule.profile', 'Required'),
            'searchable' => Yii::t('UserModule.profile', 'Searchable'),
            'directory_filter' => Yii::t('UserModule.profile', 'Use as Directory filter'),
            'title' => Yii::t('UserModule.profile', 'Title'),
            'description' => Yii::t('UserModule.profile', 'Description'),
            'sort_order' => Yii::t('UserModule.profile', 'Sort order'),
            'created_at' => Yii::t('UserModule.profile', 'Created at'),
            'created_by' => Yii::t('UserModule.profile', 'Created by'),
            'updated_at' => Yii::t('UserModule.profile', 'Updated at'),
            'updated_by' => Yii::t('UserModule.profile', 'Updated by'),
        ];
    }

    /**
     * Before deleting a profile field, inform underlying ProfileFieldType for
     * cleanup.
     */
    public function beforeDelete()
    {
        if ($this->is_system) {
            return false;
        }

        $this->fieldType->delete();
        return parent::beforeDelete();
    }

    /**
     * After Save, also saving the underlying Field Type
     */
    public function afterSave($insert, $changedAttributes)
    {

        # Cause Endless
        # $this->fieldType->save();
        return parent::afterSave($insert, $changedAttributes);
    }

    /**
     * Returns the ProfileFieldType Class for this Profile Field
     *
     * @return BaseType
     * @throws Exception
     */
    public function getFieldType(): ?BaseType
    {
        if ($this->_fieldType != null) {
            return $this->_fieldType;
        }

        if (
            $this->field_type_class != ''
            && $type = DataTypeHelper::matchClassType($this->field_type_class, fieldtype\BaseType::class, true)
        ) {
            $this->_fieldType = new $type();
            $this->_fieldType->setProfileField($this);
            return $this->_fieldType;
        }

        return null;
    }

    /**
     * Returns The Form Definition to edit the ProfileField Model.
     *
     * @return array CForm Definition
     */
    public function getFormDefinition(): array
    {
        $categories = ProfileFieldCategory::find()->orderBy('sort_order')->all();
        $profileFieldTypes = new fieldtype\BaseType();
        $isVirtualField = (!$this->isNewRecord && $this->getFieldType()->isVirtual);
        $canBeDirectoryFilter = (!$this->isNewRecord && $this->getFieldType()->canBeDirectoryFilter);

        return [
            'ProfileField' => [
                'type' => 'form',
                # 'showErrorSummary' => true,
                'elements' => [
                    'internal_name' => [
                        'type' => 'text',
                        'maxlength' => 32,
                        'class' => 'form-control',
                        'readonly' => !$this->isNewRecord, // Cannot be changed for existing record
                    ],
                    'title' => [
                        'type' => 'text',
                        'maxlength' => 32,
                        'class' => 'form-control',
                    ],
                    'description' => [
                        'type' => 'textarea',
                        'class' => 'form-control',
                    ],
                    'sort_order' => [
                        'type' => 'sortOrder',
                        'maxlength' => 32,
                        'class' => 'form-control',
                    ],
                    'translation_category' => [
                        'type' => 'text',
                        'maxlength' => 32,
                        'class' => 'form-control',
                        'value' => $this->getTranslationCategory(),
                    ],
                    // ToDo: Hide me, when Ldap Support is disabled
                    'ldap_attribute' => [
                        'type' => 'text',
                        'maxlength' => 255,
                        'class' => 'form-control',
                        'isVisible' => (!$isVirtualField),
                    ],
                    'required' => [
                        'type' => 'checkbox',
                        'isVisible' => (!$isVirtualField),
                    ],
                    'visible' => [
                        'type' => 'checkbox',
                    ],
                    'show_at_registration' => [
                        'type' => 'checkbox',
                        'isVisible' => (!$isVirtualField),
                    ],
                    'editable' => [
                        'type' => 'checkbox',
                        'isVisible' => (!$isVirtualField),
                    ],
                    'searchable' => [
                        'type' => 'checkbox',
                        'isVisible' => (!$isVirtualField),
                    ],
                    'directory_filter' => [
                        'type' => 'checkbox',
                        'isVisible' => ($canBeDirectoryFilter),
                    ],
                    'profile_field_category_id' => [
                        'type' => 'dropdownlist',
                        'items' => ArrayHelper::map($categories, 'id', 'title'),
                        'class' => 'form-control',
                    ],
                    'fieldTypeId' => [
                        'type' => 'dropdownlist',
                        'items' => array_values($profileFieldTypes->getFieldTypes()),
                        'htmlOptions' => ['options' => $profileFieldTypes->getFieldTypeItemOptions()],
                        'class' => 'form-control',
                        'readonly' => !$this->isNewRecord, // Cannot be changed for existing record
                    ],
                ],
            ]];
    }

    /**
     * Validator which checks the given internal name.
     *
     * Also ensures that internal_name could not be changed on existing records.
     */
    public function checkInternalName()
    {

        // Little bit cleanup
        $this->internal_name = strtolower($this->internal_name);
        $this->internal_name = trim($this->internal_name);

        if (!$this->isNewRecord) {
            // Dont allow changes of internal_name - Maybe not the best way to check it.
            $currentProfileField = ProfileField::findOne(['id' => $this->id]);
            if ($this->internal_name != $currentProfileField->internal_name) {
                $this->addError('internal_name', Yii::t('UserModule.profile', 'Internal name could not be changed!'));
            }
        } else {
            // Check if Internal Name is not in use yet
            if (Profile::columnExists($this->internal_name)) {
                $this->addError('internal_name', Yii::t('UserModule.profile', 'Internal name already in use!'));
            }
        }
    }

    /**
     * Validator which checks the fieldtype
     *
     * Also ensures that field_type_class could not be changed on existing records.
     */
    public function checkType()
    {

        if (!$this->isNewRecord) {
            // Dont allow changes of internal_name - Maybe not the best way to check it.
            $currentProfileField = ProfileField::findOne(['id' => $this->id]);
            if ($this->field_type_class != $currentProfileField->field_type_class) {
                $this->addError('fieldTypeId', Yii::t('UserModule.profile', 'Field Type could not be changed!'));
            }
        } else {
            $profileFieldTypes = new fieldtype\BaseType();
            if (!array_key_exists($this->field_type_class, $profileFieldTypes->getFieldTypes())) {
                $this->addError('fieldTypeId', Yii::t('UserModule.profile', 'Invalid field type!'));
            }
        }
    }

    /**
     * The id of the field type ({@see BaseType::getFieldTypeId()}), which the form sends instead of its class name.
     *
     * @since 1.20
     */
    public function getFieldTypeId(): ?int
    {
        return (new fieldtype\BaseType())->getFieldTypeId($this->field_type_class);
    }

    /**
     * Sets the field type by its id ({@see BaseType::getFieldTypeClass()}); an unknown id leaves no type.
     *
     * @since 1.20
     */
    public function setFieldTypeId($id): void
    {
        $this->field_type_class = (new fieldtype\BaseType())->getFieldTypeClass($id);
    }

    /**
     * Returns the users value for this profile field.
     */
    public function getUserValue(User $user, bool $raw = true, bool $encode = true): ?string
    {
        return $this->fieldType->getUserValue($user, $raw, $encode);
    }

    /**
     * @return string|null the `autocomplete` of the field's input, see [[AUTOCOMPLETE]]
     * @since 1.20
     */
    public function getAutocomplete(): ?string
    {
        return static::AUTOCOMPLETE[$this->internal_name] ?? null;
    }

    /**
     * Returns the translation category
     * Defaults to: models_Profile
     *
     * @return string
     */
    public function getTranslationCategory()
    {

        if ($this->translation_category != '') {
            return $this->translation_category;
        }

        return 'UserModule.profile';
    }
}
