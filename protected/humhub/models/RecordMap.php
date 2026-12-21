<?php

namespace humhub\models;

use humhub\components\ActiveRecord;
use humhub\helpers\DataTypeHelper;
use Yii;
use yii\base\Event;
use yii\db\Exception;
use yii\db\IntegrityException;

/**
 * This is the model class for table "record_map".
 *
 * @property int $id
 * @property string $model
 * @property int $pk
 */
class RecordMap extends ActiveRecord
{
    public static function tableName()
    {
        return 'record_map';
    }

    public static function getId(ActiveRecord $ar): int
    {
        if ($ar->isNewRecord) {
            throw new Exception('Could  not getID for new Record!');
        }

        return Yii::$app->runtimeCache->getOrSet(
            'rm_' . $ar::class . $ar->getPrimaryKey(),
            function () use ($ar) {
                // ToDo: Check Primary Key is 'int', otherwise throw error
                $record = static::findOne(['model' => $ar::class, 'pk' => (int)$ar->getPrimaryKey()]);
                if ($record) {
                    return $record->id;
                }

                $record = new static();
                $record->model = $ar::class;
                $record->pk = (int)$ar->getPrimaryKey();
                try {
                    if (!$record->save()) {
                        throw new Exception('Could not map ' . $record->model . ' #' . $record->pk);
                    }
                } catch (IntegrityException $e) {
                    if (!$record->isNewRecord) {
                        // Not from the insert, which succeeded: e.g. from an event handler after it
                        throw $e;
                    }

                    // Mapped by another process since the lookup above. Unlike a plain read, a shared
                    // locking read also sees its row in a transaction whose snapshot predates it. It must
                    // be answered from the index on (model, pk) alone: in such a transaction, locking the
                    // row itself (a lookup by id, FOR UPDATE) fails on MariaDB 11.8 and later
                    // (innodb_snapshot_isolation) with "Record has changed since last read".
                    $id = static::getDb()->createCommand(
                        'SELECT [[id]] FROM {{record_map}} WHERE [[model]] = :model AND [[pk]] = :pk LOCK IN SHARE MODE',
                        [':model' => $record->model, ':pk' => $record->pk],
                    )->queryScalar();
                    if ($id === false) {
                        throw $e;
                    }

                    return (int)$id;
                }

                return $record->id;
            },
        );
    }

    /**
     * @template T
     * @param class-string<T> $classType
     * @return T
     */
    public static function getById(int $recordId, string $classType, bool $logError = true)
    {
        return Yii::$app->runtimeCache->getOrSet(
            'rm_' . $recordId . $classType,
            function () use ($recordId, $classType, $logError) {
                $record = static::findOne(['id' => $recordId]);
                if ($record !== null) {
                    return static::getByModelAndPk($record->model, $record->pk, $classType, $logError);
                }
                return null;
            },
        );
    }

    /**
     * @template T
     * @param class-string<T> $classType
     * @return T
     */
    public static function getByModelAndPk(string $model, string $pk, string $classType, bool $logError = true)
    {
        if (!DataTypeHelper::isClassType($model, $classType)) {
            if ($logError) {
                Yii::warning(
                    'Invalid class type. Got: ' . $model . ' With ID ' . $pk . ' . Expected: ' . $classType,
                );
            }
            return null;
        }

        /** @var ActiveRecord $model */
        return $model::findOne(['id' => $pk]);
    }

    public static function onActiveRecordDelete(Event $event)
    {
        /** @var ActiveRecord $activeRecord */
        $activeRecord = $event->sender;

        $record = static::findOne(['model' => $activeRecord::class, 'pk' => (int)$activeRecord->getPrimaryKey()]);
        if ($record !== null) {
            $record->delete();
        }
    }

    public static function hasId(ActiveRecord $record): bool
    {
        $record = static::findOne(['model' => $record::class, 'pk' => (int)$record->getPrimaryKey()]);
        if ($record) {
            return true;
        }

        return false;
    }
}
