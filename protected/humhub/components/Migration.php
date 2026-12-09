<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components;

use humhub\modules\like\activities\LikeActivity;
use humhub\modules\like\models\Like;
use Throwable;
use Traversable;
use Yii;
use yii\db\ColumnSchemaBuilder;
use yii\db\Exception;

/**
 * Migration is the base class for representing a database migration.
 *
 * @see \yii\db\Migration
 */
class Migration extends \yii\db\Migration
{
    public const LOG_CATEGORY = 'migration';

    /**
     * @var string Main table of the current migration. MUST be overridden statically or initialized during
     *             static::__construct() or static::init()
     * @see static::safeAddForeignKeyToUserTable()
     */
    protected string $table;

    /**
     * @var string Name of the current database driver. Initialized during static::init().
     * @see static::timestampWithoutAutoUpdate()
     */
    protected string $driverName;

    /**
     * @var Throwable|null Exception that occurred during migration
     */
    protected ?Throwable $lastException = null;

    /**
     * Initializes static::$driverName
     *
     * @return void
     * @since 1.15
     * @noinspection ReturnTypeCanBeDeclaredInspection
     * @see static::$driverName
     */
    public function init()
    {
        parent::init();

        $this->driverName = $this->db->getDriverName();
    }

    /**
     * @inheritdoc
     * @since 1.15.0
     */
    public function up()
    {
        return $this->saveUpDown([$this, 'safeUp']);
    }

    /**
     * @inheritdoc
     * @since 1.15.0
     */
    public function down()
    {
        return $this->saveUpDown([$this, 'safeDown']);
    }

    /**
     * Helper function for self::up() and self::down()
     *
     * @param array $action
     *
     * @return bool|null
     * @since 1.15.0
     */
    protected function saveUpDown(array $action): ?bool
    {
        $transaction = $this->db->beginTransaction();
        try {
            if ($action() === false) {
                if ($transaction->isActive) {
                    $transaction->rollBack();
                }

                $this->logWarning('Migration {class} was not applied');

                return false;
            }

            if ($transaction->isActive) {
                $transaction->commit();
            }
        } catch (Throwable $e) {
            // Just to be sure: check if the exception was caused by committing a transaction that was not active
            if (
                ($e instanceof Exception)
                && $e->errorInfo[0] === '42000'
                && $e->errorInfo[1] === 1305
                && $e->errorInfo[2] === 'SAVEPOINT LEVEL1 does not exist'
            ) {
                // in this case, assume all is well
                return null;
            }

            $this->printException($e);

            // otherwise, if still active, roll back the transaction
            if ($transaction->isActive) {
                $transaction->rollBack();
            }

            $this->logException($e, end($action));

            return false;
        }

        return null;
    }

    /**
     * @param string $table
     * @param $columns
     * @param string|null $options
     *
     * @return bool indicates if the table has been created
     * @see static::createTable()
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function safeCreateTable(string $table, $columns, ?string $options = null)
    {
        try {
            $this->createTable($table, $columns, $options);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to create a table '$table'", $e);
            return false;
        }
    }

    /**
     * @param string $table
     *
     * @return bool indicates if the table has been dropped
     * @see static::dropTable()
     * @noinspection PhpUnused
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function safeDropTable(string $table)
    {
        try {
            $this->dropTable($table);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to drop a table '$table'", $e);
            return false;
        }
    }

    /**
     * Check if the column already exists in the table
     *
     * @param string $column
     * @param string $table
     *
     * @return bool
     * @since 1.9.1
     */
    protected function columnExists(string $column, string $table): bool
    {
        $tableSchema = $this->db->getTableSchema($table, true);
        return $tableSchema && in_array($column, $tableSchema->columnNames, true);
    }

    /**
     * @return bool indicates if column has been dropped
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function safeDropColumn(string $table, string $column)
    {
        try {
            $this->dropColumn($table, $column);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to drop a column '$column' from table '$table'", $e);
            return false;
        }
    }

    /**
     * @param string $table table name
     * @param string $column column name
     * @param string|ColumnSchemaBuilder $type column type
     *
     * @return bool indicates if column has been added
     * @see static::addColumn()
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function safeAddColumn(string $table, string $column, $type)
    {
        try {
            $this->addColumn($table, $column, $type);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to add a column '$column' on table '$table'", $e);
            return false;
        }
    }

    /**
     * Rename the column
     *
     * @param string $table the table whose column is to be renamed
     * @param string $name the old name of the column
     * @param string $newName the new name of the column
     *
     * @return bool indicates if column has been renamed
     * @see static::renameColumn()
     * @noinspection PhpMissingReturnTypeInspection
     * @since 1.17
     */
    protected function safeRenameColumn(string $table, string $name, string $newName): bool
    {
        try {
            $this->renameColumn($table, $name, $newName);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to rename a column '$name' to '$newName' in table '$table'", $e);
            return false;
        }
    }

    /**
     * Alter column
     *
     * @param string $table the table whose column is to be changed. The table name will be properly quoted by the method.
     * @param string $column the name of the column to be changed. The name will be properly quoted by the method.
     * @param string $type the new column type. The [[QueryBuilder::getColumnType()]] method will be invoked to convert abstract column type (if any)
     *
     * @return bool indicates if column has been altered
     * @see static::alterColumn()
     * @noinspection PhpMissingReturnTypeInspection
     * @since 1.18
     */
    protected function safeAlterColumn(string $table, string $column, string $type): bool
    {
        try {
            $this->alterColumn($table, $column, $type);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to alter a column '$column' to type '$type' in table '$table'", $e);
            return false;
        }
    }

    /**
     * Check if the index already exists in the table
     *
     * @param string $index
     * @param string $table
     *
     * @return bool
     * @throws Exception
     * @since 1.9.1
     */
    protected function indexExists(string $index, string $table): bool
    {
        return (bool) $this->db->createCommand('SHOW KEYS FROM ' . $this->db->quoteTableName($table)
            . ' WHERE Key_name = ' . $this->db->quoteValue($index))
            ->queryOne();
    }

    /**
     * Create an index if it doesn't exist yet
     *
     * @param string $index
     * @param string $table
     * @param string|array $columns
     * @param bool $unique
     *
     * @return bool indicates if the index has been created
     * @throws Exception
     * @since 1.9.1
     * @see static::createIndex()
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function safeCreateIndex(string $index, string $table, $columns, bool $unique = false)
    {
        try {
            $this->createIndex($index, $table, $columns, $unique);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to create an index '$index' on table '$table'", $e);
            return false;
        }
    }

    /**
     * Drop an index if it exists in the table
     *
     * @param string $index
     * @param string $table
     *
     * @return bool indicates if the index has been dropped
     * @since 1.9.1
     * @see static::dropIndex()
     * @noinspection PhpUnused
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function safeDropIndex(string $index, string $table)
    {
        try {
            $this->dropIndex($index, $table);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to drop an index '$index' from table '$table'", $e);
            return false;
        }
    }

    /**
     * Add a primary index if it doesn't exist yet
     *
     * @param string $index
     * @param string $table
     * @param string|array $columns
     *
     * @return bool indicates if key has been added
     * @since 1.9.1
     * @see static::addPrimaryKey()
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function safeAddPrimaryKey(string $index, string $table, $columns)
    {
        try {
            $this->addPrimaryKey($index, $table, $columns);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to create a primary index '$index' on table '$table'", $e);
            return false;
        }
    }

    /**
     * Drop a primary index if it exists in the table
     *
     * @param string $index
     * @param string $table
     *
     * @return bool indicates if key has been added
     * @since 1.9.1
     * @see static::dropPrimaryKey()
     * @noinspection PhpUnused
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function safeDropPrimaryKey(string $index, string $table)
    {
        try {
            $this->dropPrimaryKey($index, $table);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to drop a primary index '$index' from table '$table'", $e);
            return false;
        }
    }

    /**
     * Add a foreign index if it doesn't exist yet
     *
     * @param string $index
     * @param string $table
     * @param string|array $columns
     * @param string $refTable
     * @param string|array $refColumns
     * @param string|null $delete
     * @param string|null $update
     *
     * @return bool indicates if key has been added
     * @since 1.9.1
     * @see static::addForeignKey()
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function safeAddForeignKey(string $index, string $table, $columns, string $refTable, $refColumns, ?string $delete = null, ?string $update = null)
    {
        try {
            $this->addForeignKey($index, $table, $columns, $refTable, $refColumns, $delete, $update);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to create a foreign index '$index' on table '$table'", $e);
            return false;
        }
    }

    /**
     * Drop a foreign key if it exists in the table
     *
     * @param string $index
     * @param string $table
     *
     * @return bool indicates if key has been dropped
     * @since 1.9.1
     * @noinspection PhpUnused
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function safeDropForeignKey(string $index, string $table)
    {
        try {
            $this->dropForeignKey($index, $table);
            return true;
        } catch (\Exception $e) {
            $this->safeSkipCommand("Tried to drop a foreign index '$index' from table '$table'", $e);
            return false;
        }
    }

    /**
     * Add a foreign key constraint to the user table on the field indicated.
     *
     * @param string $sourceField Source field referencing `user.id`
     *
     * @return bool indicates if key has been added
     * @throws Exception
     * @see static::$table
     * @since 1.15
     * @noinspection PhpMissingReturnTypeInspection
     **/
    public function safeAddForeignKeyToUserTable(string $sourceField)
    {
        // add foreign key for table `user`
        return $this->safeAddForeignKey(
            sprintf("fk-%s-%s", $this->table, $sourceField),
            $this->table,
            $sourceField,
            'user',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    /**
     * Add a foreign key constraint to the user table on the `updated_by` field.
     *
     * @return bool indicates if key has been added
     * @throws Exception
     * @see static::safeAddForeignKeyToUserTable()
     * @since 1.15
     * @noinspection PhpUnused
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function safeAddForeignKeyUpdatedBy()
    {
        return $this->safeAddForeignKeyToUserTable('updated_by');
    }

    /**
     * Add a foreign key constraint to the user table on the `created_by` field.
     *
     * @return bool indicates if key has been added
     * @throws Exception
     * @see static::safeAddForeignKeyToUserTable()
     * @since 1.15
     * @noinspection PhpUnused
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function safeAddForeignKeyCreatedBy()
    {
        return $this->safeAddForeignKeyToUserTable('created_by');
    }


    /**
     * Returns the field configuration for a FK field
     *
     * @return ColumnSchemaBuilder
     * @since 1.15
     * @noinspection PhpUnused
     */
    public function integerReferenceKey(): ColumnSchemaBuilder
    {
        return $this->integer(11)
            ->notNull();
    }

    /**
     * Returns the field configuration for a timestamp field that does not get automatically updated by mysql in case it
     * being the first timestamp column in the table.
     *
     * @param $precision
     *
     * @return ColumnSchemaBuilder
     * @since 1.15
     * @see https://dev.mysql.com/doc/refman/8.0/en/timestamp-initialization.html
     */
    public function timestampWithoutAutoUpdate($precision = null): ColumnSchemaBuilder
    {
        // Make sure to define the default table storage engine
        return in_array($this->driverName, ['mysql', 'mysqli'], true)
            ? $this->timestamp($precision)
                ->append('DEFAULT CURRENT_TIMESTAMP')
            : $this->timestamp($precision);
    }


    /**
     * Renames a class
     *
     * This is often required because some classes are also stored in the database,
     * e.g. for polymorphic relations.
     *
     * This method is also required for 0.20 namespace migration!
     *
     * @param string $oldClass
     * @param string $newClass
     *
     * @throws Exception
     */
    protected function renameClass(string $oldClass, string $newClass): void
    {
        if ($this->db->getTableSchema('activity', true)->getColumn('object_model') !== null) {
            $this->updateSilent('activity', ['object_model' => $newClass], ['object_model' => $oldClass]);
        }

        $this->updateSilent('activity', ['class' => $newClass], ['class' => $oldClass]);

        if ($this->db->getTableSchema('comment', true)->getColumn('object_model') !== null) {
            $this->updateSilent('comment', ['object_model' => $newClass], ['object_model' => $oldClass]);
        }

        if ($this->db->getTableSchema('like', true)->getColumn('object_model') !== null) {
            $this->updateSilent('like', ['object_model' => $newClass], ['object_model' => $oldClass]);
        }

        $this->updateSilent('content', ['object_model' => $newClass], ['object_model' => $oldClass]);
        $this->updateSilent('file', ['object_model' => $newClass], ['object_model' => $oldClass]);

        if ($this->db->getTableSchema('notification', true)->getColumn('source_class') !== null) {
            $this->updateSilent('notification', ['source_class' => $newClass], ['source_class' => $oldClass]);
        }

        $this->updateSilent('notification', ['class' => $newClass], ['class' => $oldClass]);

        // A (model, pk) collision with an existing record of the new class aborts on purpose
        if ($this->db->getTableSchema('record_map', true) !== null) {
            $this->updateSilent('record_map', ['model' => $newClass], ['model' => $oldClass]);
        }

        $this->updateSilent('user_mentioning', ['object_model' => $newClass], ['object_model' => $oldClass]);
        $this->updateSilent('user_follow', ['object_model' => $newClass], ['object_model' => $oldClass]);

        //$this->updateSilent('wall', ['object_model' => $newClass], ['object_model' => $oldClass]);

        if ($this->db->getTableSchema('like')->getColumn('object_model') !== null) {
            /**
             * Looking up "NewLike" activities with this className
             * Since 0.20 the className changed to Like (is not longer the target object, e.g. post)
             *
             * Use a raw query for better performance.
             */
            $updateSql = "
                UPDATE activity
                LEFT JOIN `like` ON like.object_model=activity.object_model AND like.object_id=activity.object_id
                SET activity.object_model=:likeModelClass, activity.object_id=like.id
                WHERE activity.class=:likedActivityClass AND like.id IS NOT NULL and activity.object_model != :likeModelClass
            ";

            Yii::$app->db->createCommand($updateSql, [
                ':likeModelClass' => Like::class,
                ':likedActivityClass' => LikeActivity::class,
            ])->execute();
        }
    }

    /**
     * Creates and executes an UPDATE SQL statement without any output.
     * The method will properly escape the column names and bind the values to be updated.
     *
     * @param string $table the table to be updated.
     * @param array|Traversable $columns the column data (name => value) to be updated.
     * @param array|string $condition the conditions that will be put in the WHERE part. Please
     * refer to [[Query::where()]] on how to specify conditions.
     * @param array|Traversable $params the parameters to be bound to the query.
     *
     * @throws Exception
     */
    public function updateSilent(string $table, $columns, $condition = '', $params = []): void
    {
        $this->db->createCommand()->update($table, $columns, $condition, $params)->execute();
    }

    /**
     * Creates and executes an INSERT SQL statement without any output
     * The method will properly escape the column names, and bind the values to be inserted.
     *
     * @param string $table the table that new rows will be inserted into.
     * @param array|Traversable $columns the column data (name => value) to be inserted into the table.
     *
     * @throws Exception
     */
    public function insertSilent(string $table, $columns): void
    {
        $this->db->createCommand()->insert($table, $columns)->execute();
    }

    /**
     * @inheritdoc
     *
     * On MySQL/MariaDB, new tables are created with the same collation as the existing `user` table, instead of
     * the (possibly different) default collation of the database. This avoids "Illegal mix of collations" errors
     * when string columns of different tables are later compared or joined.
     *
     * On a fresh installation, where the `user` table does not exist yet, the database's own default collation
     * is used, same as before.
     *
     * @since 1.19
     */
    public function createTable($table, $columns, $options = null)
    {
        if ($options === null && $this->db->getDriverName() === 'mysql') {
            $referenceCollation = $this->getReferenceCollation();
            if ($referenceCollation !== null) {
                $options = 'COLLATE ' . $referenceCollation;
            }
        }

        parent::createTable($table, $columns, $options);
    }

    /**
     * Returns the collation of the `user` table (MySQL/MariaDB only), used as the reference collation by
     * {@see static::createTable()} and {@see static::safeConvertTableCollation()}. Returns `null` on a fresh
     * installation, where the `user` table does not exist yet.
     *
     * @return string|null
     * @since 1.19
     */
    protected function getReferenceCollation(): ?string
    {
        return Yii::$app->runtimeCache->getOrSet(__METHOD__, function () {
            return $this->getTableCollation('user');
        });
    }

    /**
     * Returns the collation of a table (MySQL/MariaDB only), or `null` if the table does not exist.
     *
     * @param string $table Table name without prefix braces
     * @return string|null
     * @since 1.19
     */
    protected function getTableCollation(string $table): ?string
    {
        $rawName = $this->db->schema->getRawTableName($table);
        $collation = $this->db->createCommand(
            'SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :name',
            [':name' => $rawName],
        )->queryScalar();

        return $collation === false ? null : $collation;
    }

    /**
     * Returns the collation and character set of a table (MySQL/MariaDB only), or `null` if the table does not
     * exist.
     *
     * Unlike {@see static::getTableCollation()}, this also resolves the character set implied by the
     * collation. This is needed for `ALTER TABLE ... CONVERT TO`, which (unlike `CREATE TABLE`) requires an
     * explicit `CHARACTER SET` clause and does not infer it from `COLLATE` alone. Assuming `utf8mb4` here would
     * be wrong for a reference table using a different charset family, e.g. a legacy `utf8mb3`/`utf8` collation.
     *
     * MariaDB 10.10+ lists its UCA 14.0 collations (e.g. `utf8mb4_uca1400_ai_ci`, the default since MariaDB 11.5)
     * in `information_schema.COLLATIONS` only under a charset-independent name (`uca1400_ai_ci`) with a `NULL`
     * character set. In that case, the character set is taken from the collation name, which always starts with
     * the name of its character set.
     *
     * @param string $table Table name without prefix braces
     * @return array{charset: string, collation: string}|null
     * @since 1.19
     */
    protected function getTableCharsetAndCollation(string $table): ?array
    {
        $rawName = $this->db->schema->getRawTableName($table);
        $result = $this->db->createCommand(
            'SELECT c.CHARACTER_SET_NAME AS charset, t.TABLE_COLLATION AS collation'
            . ' FROM information_schema.TABLES t'
            . ' LEFT JOIN information_schema.COLLATIONS c ON c.COLLATION_NAME = t.TABLE_COLLATION'
            . ' WHERE t.TABLE_SCHEMA = DATABASE() AND t.TABLE_NAME = :name',
            [':name' => $rawName],
        )->queryOne();

        if ($result === false || empty($result['collation'])) {
            return null;
        }

        $result['charset'] ??= strstr($result['collation'], '_', true) ?: null;

        return $result['charset'] === null ? null : $result;
    }

    /**
     * Converts an existing table to the collation of a reference table (MySQL/MariaDB only), so subsequent
     * joins between the two tables don't fail with "Illegal mix of collations".
     *
     * Does nothing if either table cannot be found, or if $table already has the reference collation.
     *
     * Note: if this is called repeatedly for the same $table against different $referenceTable tables whose
     * collations differ from each other (e.g. `record_map` is matched against `like`, and separately against
     * `activity`), $table ends up matching only the last reference table it was converted to. This is
     * acceptable here because `like`, `activity` and `record_map` are never joined directly on string columns
     * outside of these migrations themselves.
     *
     * @param string $table Table to convert, without prefix braces
     * @param string $referenceTable Table whose collation to match, without prefix braces
     * @return bool Whether the table has been converted
     * @since 1.19
     */
    protected function safeConvertTableCollation(string $table, string $referenceTable): bool
    {
        if ($this->db->getDriverName() !== 'mysql') {
            return false;
        }

        $reference = $this->getTableCharsetAndCollation($referenceTable);
        if ($reference === null) {
            return false;
        }

        $currentCollation = $this->getTableCollation($table);
        if ($currentCollation === null || $currentCollation === $reference['collation']) {
            return false;
        }

        $this->execute(
            'ALTER TABLE ' . $this->db->quoteTableName($table)
            . ' CONVERT TO CHARACTER SET ' . $reference['charset'] . ' COLLATE ' . $reference['collation'],
        );

        return true;
    }

    /**
     * Returns whether this is a completely new installation with an empty database (installation process).
     *
     * @return bool
     * @since 1.8
     */
    protected function isInitialInstallation(): bool
    {
        return Yii::$app->runtimeCache->getOrSet(__METHOD__, function (): bool {
            Yii::$app->settings->reload();
            return (!Yii::$app->installationState->hasState(InstallationState::STATE_INSTALLED));
        });
    }

    /**
     * Get data from database dsn config
     *
     * @since 1.9.3
     *
     * @param string $name 'host', 'port', 'dbname'
     *
     * @return string|null
     */
    private function getDsnAttribute(string $name): ?string
    {
        return preg_match('/' . preg_quote($name) . '=([^;]*)/', $this->db->dsn, $match)
            ? $match[1]
            : null;
    }

    /**
     * @param string $message Message to be logged
     * @param array $params Parameters to translate in $message
     *
     * @return void
     * @since 1.15.0
     */
    protected function logError(string $message, array $params = []): void
    {
        Yii::error($this->logTranslation($message, $params), self::LOG_CATEGORY);
    }

    /**
     * @param string $message Message to be logged
     * @param array $params Parameters to translate in $message
     *
     * @return void
     * @since 1.15.0
     */
    protected function logWarning(string $message, array $params = []): void
    {
        Yii::warning($this->logTranslation($message, $params), self::LOG_CATEGORY);
    }

    /**
     * @param string $message Message to be logged
     * @param array $params Parameters to translate in $message
     *
     * @return void
     * @since 1.15.0
     * @noinspection PhpUnused
     */
    protected function logInfo(string $message, array $params = []): void
    {
        Yii::info($this->logTranslation($message, $params), self::LOG_CATEGORY);
    }

    /**
     * @param string $message Message to be logged
     * @param array $params Parameters to translate in $message
     *
     * @return void
     * @since 1.15.0
     */
    protected function logDebug(string $message, array $params = []): void
    {
        Yii::debug($this->logTranslation($message, $params), self::LOG_CATEGORY);
    }


    /**
     * Translate log messages
     *
     * @param string $message Message to be logged
     * @param array $params Parameters to translate in $message
     *
     * @return void
     * @since 1.15.0
     */
    protected function logTranslation(string $message, array $params = []): string
    {
        // make sure the class is set
        $params['class'] ??= static::class;

        if (!str_contains('{class}', $message)) {
            $message = "Migration {class}: $message";
        }

        // enclose keys in curly brackets
        $params = array_combine(array_map(static fn($key): string => "{{$key}}", array_keys($params)), $params);

        // replace "{key}" with "value"
        return strtr($message, $params);
    }

    /**
     * Get data from database dsn config
     *
     * @param Throwable $e The Throwable to be logged
     * @param string $method The Method that was running
     *
     * @since 1.15.0
     */
    protected function logException(Throwable $e, string $method): void
    {
        $this->logError(
            'Migration {class}::{method}() failed: {message} ({file}:{line}). See debug log for full trace.',
            [
                'method' => $method,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ],
        );

        $this->logDebug($e->getTraceAsString());
    }

    /**
     * Required, since parent is private ...
     *
     * @param Throwable $t
     */
    private function printException(Throwable $t): void
    {
        $this->lastException = $t;

        echo 'Exception: ' . $t->getMessage() . ' (' . $t->getFile() . ':' . $t->getLine() . ")\n";
        echo $t->getTraceAsString() . "\n";
    }

    public function getLastException(): ?Throwable
    {
        return $this->lastException;
    }

    protected function safeSkipCommand(string $log, ?\Exception $exception = null): void
    {
        if (!$this->compact) {
            echo "\n" . '      - Skipped'
                . ($exception instanceof Exception && isset($exception->errorInfo[2]) ? ': ' . $exception->errorInfo[2] : '')
                . "\n";
        }

        $this->logWarning($log . ($exception instanceof \Exception ? '. Error: ' . $exception->getMessage() : ''));
    }
}
