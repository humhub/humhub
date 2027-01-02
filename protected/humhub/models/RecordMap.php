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
     * The record ids of many records at once - one query per model for the known ones, one
     * insert per record that has none yet - instead of one query per record the way repeated
     * {@see self::getId()} calls would. Later `getId()` calls for them are answered from the
     * per-request cache.
     *
     * @param ActiveRecord[] $records saved records, of any models
     * @return array<int|string, int> the record id of each record, under its key
     * @since 1.20
     */
    public static function getIds(array $records): array
    {
        // model => [pk => record id]
        $known = [];
        foreach ($records as $record) {
            if ($record->isNewRecord) {
                throw new Exception('Could not get the record id of a new record!');
            }
            $known[$record::class][(int)$record->getPrimaryKey()] = null;
        }

        foreach ($known as $model => $pks) {
            $rows = static::find()
                ->select(['id', 'pk'])
                ->where(['model' => $model, 'pk' => array_keys($pks)])
                ->asArray()
                ->all();
            foreach ($rows as $row) {
                $known[$model][(int)$row['pk']] = (int)$row['id'];
            }
        }

        $ids = [];
        foreach ($records as $key => $record) {
            $pk = (int)$record->getPrimaryKey();
            // getId() inserts the missing ones, and caches every one of them
            $id = $known[$record::class][$pk];
            if ($id !== null) {
                Yii::$app->runtimeCache->set('rm_' . $record::class . $pk, $id);
            }
            $ids[$key] = $id ?? static::getId($record);
        }

        return $ids;
    }

    /**
     * Resolves one record id; `null` for an unknown id or a record of another type (logged as
     * a warning unless `$logError` is `false`). Cached per request.
     *
     * @template T
     * @param class-string<T> $classType
     * @return T|null
     */
    public static function getById(int $recordId, string $classType, bool $logError = true)
    {
        return Yii::$app->runtimeCache->getOrSet(
            'rm_' . $recordId . $classType,
            fn() => static::resolve([$recordId], $classType, [], $logError)[$recordId] ?? null,
        );
    }

    /**
     * Resolves many record ids at once - one query for the mapping plus one per involved
     * model, instead of two per id the way repeated {@see self::getById()} calls would.
     *
     * Ids that do not exist, or whose record is not of the expected type, are absent from
     * the result; a caller that needs to react to that compares the key sets. The optional
     * `$with` argument is passed to the model query, so a caller that will touch relations
     * of every record (typically `content`) can eager-load them here rather than paying a
     * query per record afterwards.
     *
     * @template T
     * @param int[] $recordIds
     * @param class-string<T> $classType
     * @param string[] $with relations to eager-load
     * @return array<int, T> record id => record, in no particular order
     * @since 1.20
     */
    public static function getByIds(array $recordIds, string $classType, array $with = []): array
    {
        $recordIds = array_values(array_unique(array_map('intval', $recordIds)));

        if ($recordIds === []) {
            return [];
        }

        return static::resolve($recordIds, $classType, $with);
    }

    /**
     * The one resolution path behind {@see self::getById()} and {@see self::getByIds()}.
     *
     * @param int[] $recordIds
     * @param string[] $with
     * @param bool $logMismatch whether a mapping of another type than `$classType` is worth a
     *        warning - it is for a single lookup, not for a batch that filters by type on purpose
     * @return array<int, ActiveRecord> record id => record
     */
    private static function resolve(array $recordIds, string $classType, array $with, bool $logMismatch = false): array
    {
        // model => [pk => record id]
        $pksByModel = [];
        foreach (static::find()->where(['id' => $recordIds])->all() as $mapping) {
            if (!DataTypeHelper::isClassType($mapping->model, $classType)) {
                if ($logMismatch) {
                    Yii::warning(
                        'Invalid class type. Got: ' . $mapping->model . ' With ID ' . $mapping->pk . ' . Expected: ' . $classType,
                    );
                }
                continue;
            }
            $pksByModel[$mapping->model][(int)$mapping->pk] = (int)$mapping->id;
        }

        $records = [];
        foreach ($pksByModel as $model => $recordIdsByPk) {
            /** @var ActiveRecord $model */
            $query = $model::find()->where(['id' => array_keys($recordIdsByPk)]);

            if ($with !== []) {
                $query->with($with);
            }

            foreach ($query->all() as $record) {
                $records[$recordIdsByPk[(int)$record->getPrimaryKey()]] = $record;
            }
        }

        return $records;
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

    public static function onActiveRecordDelete(Event $event): void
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
        return (bool) $record;
    }
}
