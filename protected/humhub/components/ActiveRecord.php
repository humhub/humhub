<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components;

use humhub\modules\file\components\FileManager;
use humhub\modules\user\models\User;
use Yii;
use yii\base\InvalidConfigException;
use yii\db\ActiveQuery;
use yii\db\ColumnSchema;
use yii\db\Expression;
use yii\validators\Validator;

/**
 * Description of ActiveRecord
 *
 * @property FileManager $fileManager
 * @property string|Expression|null $created_at only if the table has the column
 * @property int|null $created_by only if the table has the column
 * @property string|Expression|null $updated_at only if the table has the column
 * @property int|null $updated_by only if the table has the column
 * @property User $createdBy
 * @property User $updatedBy
 * @author luke
 */
class ActiveRecord extends \yii\db\ActiveRecord
{
    private ?FileManager $_fileManager = null;

    /**
     * @var bool enable file history for attached files
     * @since 1.10
     */
    public $fileManagerEnableHistory = false;

    /**
     * @event Event is used to append rules what defined in [[rules()]].
     */
    public const EVENT_APPEND_RULES = 'appendRules';

    /**
     * @inheritdoc
     */
    public function beforeSave($insert)
    {
        if ($insert) {
            if ($this->hasAttribute('created_at') && $this->created_at == '') {
                $this->created_at = date('Y-m-d H:i:s');
            }

            if (isset(Yii::$app->user) && $this->hasAttribute('created_by') && $this->created_by == '') {
                $this->created_by = Yii::$app->user->id;
            }
        }

        if ($this->hasAttribute('updated_at')) {
            $this->updated_at = date('Y-m-d H:i:s');
        }
        if (isset(Yii::$app->user->id) && $this->hasAttribute('updated_by')) {
            $this->updated_by = Yii::$app->user->id;
        }

        return parent::beforeSave($insert);
    }

    /**
     * @inheritdoc
     */
    public function afterSave($insert, $changedAttributes)
    {
        if ($this->hasAttribute('created_at') && $this->created_at instanceof Expression) {
            $this->created_at = date('Y-m-d H:i:s');
        }

        if ($this->hasAttribute('updated_at') && $this->updated_at instanceof Expression) {
            $this->updated_at = date('Y-m-d H:i:s');
        }

        parent::afterSave($insert, $changedAttributes);
    }

    /**
     * Returns a unique id for this record/model
     *
     * @return string Unique Id of this record
     */
    public function getUniqueId()
    {
        return str_replace('\\', '', static::class) . '_' . $this->primaryKey;
    }

    /**
     * Relation to User defined in created_by attribute
     *
     * @return ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Relation to User defined in updated_by attribute
     *
     * @return ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    /**
     * Returns the file manager for this record
     *
     * @return FileManager the file manager instance
     */
    public function getFileManager()
    {
        $this->_fileManager ??= new FileManager([
            'record' => $this,
        ]);

        return $this->_fileManager;
    }

    /**
     * Returns the errors as string for all attribute or a single attribute.
     *
     * @param string $attribute attribute name. Use null to retrieve errors for all attributes.
     * @return string the error message
     * @since 1.2
     */
    public function getErrorMessage($attribute = null)
    {
        $message = '';
        foreach ($this->getErrors($attribute) as $attribute => $errors) {
            $message .= $attribute . ': ' . implode(', ', $errors) . ', ';
        }

        return $message;
    }

    /**
     * Serializes attributes and oldAttributes of this record.
     *
     * Note: Subclasses have to include $this->getAttributes() and $this->getOldAttributes()
     * in the serialized array.
     *
     * @link http://php.net/manual/en/function.serialize.php
     * @since 1.2
     */
    public function __serialize(): array
    {
        return [
            'attributes' => $this->getAttributes(),
            'oldAttributes' => $this->getOldAttributes(),
        ];
    }

    /**
     * Unserializes the given string, calls the init() function and sets the attributes and oldAttributes.
     *
     * Note: Subclasses have to call $this->init() if overwriting this function.
     *
     * @link http://php.net/manual/en/function.unserialize.php
     * @param array $unserializedArr
     */
    public function __unserialize($unserializedArr)
    {
        $this->init();
        $this->setAttributes($unserializedArr['attributes'], false);
        $this->setOldAttributes($unserializedArr['oldAttributes']);
    }

    /**
     * @inheritdoc
     */
    public function getAttributeLabel($attribute)
    {
        return $attribute === null ? '' : parent::getAttributeLabel($attribute);
    }

    /**
     * @inheritdoc
     */
    public function createValidators()
    {
        $validators = parent::createValidators();

        $event = new Event();
        $this->trigger(self::EVENT_APPEND_RULES, $event);

        if (is_array($event->result)) {
            foreach ($event->result as $rule) {
                if ($rule instanceof Validator) {
                    $validators->append($rule);
                } elseif (is_array($rule) && isset($rule[0], $rule[1])) { // attributes, validator type
                    $validator = Validator::createValidator($rule[1], $this, (array)$rule[0], array_slice($rule, 2));
                    $validators->append($validator);
                } else {
                    throw new InvalidConfigException('Invalid validation rule: a rule must specify both attribute names and validator type.');
                }
            }
        }

        return $validators;
    }

    /**
     * @inheritdoc
     */
    public function setAttributes($values, $safeOnly = true)
    {
        if (is_array($values)) {
            $schema = static::getTableSchema();

            foreach ($values as $name => $value) {
                // Make sure integers are stored with correct data type
                $column = $schema->getColumn($name);
                if ($this->columnValueCanBeNormalized($column, $value)) {
                    $values[$name] = $column->phpTypecast($value);
                }
            }
        }

        parent::setAttributes($values, $safeOnly);
    }

    /**
     * Check when the column value can be normalized to correct format,
     * e.g. string formatted value '123' should be converted to integer value 123
     *
     * @param mixed $value
     */
    private function columnValueCanBeNormalized(?ColumnSchema $column, $value): bool
    {
        if (!$column instanceof ColumnSchema) {
            return false;
        }

        if ($column->phpType === 'integer') {
            return is_string($value) && preg_match('/^\d+$/', $value);
        }

        return false;
    }

    /**
     * Returns the class used in the polymorphic content relation.
     * By default, this function will return the static class.
     *
     * Subclasses of existing content record classes may overwrite this function in order to remain the actual
     * base type as follows:
     *
     * ```
     * public static function getObjectModel(): string {
     *     return BaseType::class
     * }
     * ```
     *
     * This will force the usage of the `BaseType` class when creating, deleting or querying the content relation.
     * This is used in cases in which a subclass extends the a base record class without implementing a custom content type.
     */
    public static function getObjectModel(): string
    {
        return static::class;
    }

    /**
     * Remove attributes from all scenarios
     *
     * @since 1.18
     */
    public function removeScenarioAttributes(array &$scenarios, string|array $attributes): void
    {
        if (is_string($attributes)) {
            $attributes = [$attributes];
        }

        foreach ($scenarios as $scenario => $scenarioAttributes) {
            foreach ($attributes as $attribute) {
                $attrIndex = array_search($attribute, $scenarioAttributes, true);
                if ($attrIndex !== false) {
                    unset($scenarios[$scenario][$attrIndex]);
                }
            }
        }
    }
}
