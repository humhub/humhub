<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\installer\forms;

use humhub\helpers\ArrayHelper;
use humhub\helpers\ConfigHelper;
use Yii;
use yii\base\Model;

/**
 * DatabaseForm holds all required database settings.
 *
 * @since 0.5
 */
class DatabaseForm extends Model
{
    /**
     * @var string hostname
     */
    public $hostname;

    /**
     * @var int port
     */
    public $port;

    /**
     * @var string username
     */
    public $username;

    /**
     * @var string password
     */
    public $password;

    /**
     * @var string database name
     */
    public $database;

    /**
     * @var string Create database if it doesn't exist
     */
    public $create;

    private array $fixedAttributes = [];

    /**
     * @var array Additional db component configuration that is not represented
     *            by the form fields (e.g. PDO `attributes` for SSL connections),
     *            preserved from the existing configuration so it survives the
     *            temporary connections built during setup.
     */
    private array $extraDbConfig = [];

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['hostname', 'username', 'database'], 'required'],
            ['hostname', 'validateHostOfFixedPassword', 'skipOnEmpty' => false],
            ['password', 'safe'],
            ['port', 'integer'],
            // The name is put into the DSN and SQL statements as it is
            ['database', 'match', 'pattern' => '/^[\w$-]+$/u', 'when' => fn($model): bool => !$model->isFixed('database'), 'enableClientValidation' => false],
            ['create', 'in', 'range' => [0, 1]],
        ];
    }

    /**
     * Attributes fixed by the configuration (see [[autoLoad()]]) cannot be changed by the request.
     *
     * @inheritdoc
     */
    public function safeAttributes()
    {
        return array_values(array_diff(parent::safeAttributes(), $this->fixedAttributes));
    }

    /**
     * A password fixed by the configuration must only be sent to the host of the configuration,
     * never to a host given in the request.
     *
     * @param string $attribute
     */
    public function validateHostOfFixedPassword($attribute)
    {
        if ($this->isFixed('password') && !$this->isFixed('hostname')) {
            $this->addError($attribute, Yii::t('InstallerModule.base', 'The database password is set in the configuration, so the hostname must be set there as well.'));
        }
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels(): array
    {
        return [
            'hostname' => Yii::t('InstallerModule.base', 'Hostname'),
            'port' => Yii::t('InstallerModule.base', 'Port'),
            'username' => Yii::t('InstallerModule.base', 'Username'),
            'password' => Yii::t('InstallerModule.base', 'Password'),
            'database' => Yii::t('InstallerModule.base', 'Name of Database'),
            'create' => Yii::t('InstallerModule.base', "Create the database if it doesn't exist yet."),
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeHints(): array
    {
        return [
            'hostname' => Yii::t(
                'InstallerModule.base',
                'Hostname of your MySQL Database Server (e.g. localhost if MySQL is running on the same machine)',
            ),
            'port' => Yii::t(
                'InstallerModule.base',
                'Optional: Port of your MySQL Database Server. Leave empty to use default port.',
            ),
            'username' => Yii::t('InstallerModule.base', 'Your MySQL username'),
            'password' => Yii::t('InstallerModule.base', 'Your MySQL password.'),
            'database' => Yii::t('InstallerModule.base', 'The name of the database you want to run HumHub in.'),
        ];
    }

    public function autoLoad(): void
    {
        $dbConfig = ConfigHelper::instance()->get('components.db', ConfigHelper::SET_COMMON | ConfigHelper::SET_ENV);

        // Preserve additional db configuration (e.g. PDO `attributes` for SSL)
        // that is not covered by the form fields, so it is not dropped from the
        // temporary connections built during setup.
        $this->extraDbConfig = array_diff_key(
            is_array($dbConfig) ? $dbConfig : [],
            array_flip(['class', 'dsn', 'username', 'password']),
        );

        if (!empty($username = ArrayHelper::getValue($dbConfig, 'username'))) {
            $this->username = $username;
            $this->fixedAttributes[] = 'username';
        }

        if (!empty($password = ArrayHelper::getValue($dbConfig, 'password'))) {
            $this->password = $password;
            $this->fixedAttributes[] = 'password';
        }

        $dsn = ArrayHelper::getValue($dbConfig, 'dsn', '');

        if (preg_match('/host=([^;]+)/', (string) $dsn ?: '', $matches)) {
            $this->hostname = $matches[1];
            $this->fixedAttributes[] = 'hostname';
        }

        if (preg_match('/port=([^;]+)/', (string) $dsn ?: '', $matches)) {
            $this->port = $matches[1];
            $this->fixedAttributes[] = 'port';
        } elseif ($this->isFixed('hostname')) {
            // A fixed host without a port means the default port, not one from the request
            $this->port = '';
            $this->fixedAttributes[] = 'port';
        }

        if (preg_match('/dbname=([^;]+)/', (string) $dsn ?: '', $matches)) {
            $this->database = $matches[1];
            $this->create = true;
            $this->fixedAttributes[] = 'database';
        }
    }

    private function getDsn(bool $includeDatabaseName = true): string
    {
        $connectionString = 'mysql:host=' . $this->hostname;
        if ($this->port !== '') {
            $connectionString .= ';port=' . $this->port;
        }
        if ($includeDatabaseName) {
            $connectionString .= ';dbname=' . $this->database;
        }

        return $connectionString;
    }

    public function getDbConfigAsArray(bool $includeDatabaseName = true): array
    {
        return ArrayHelper::merge(
            $this->extraDbConfig,
            [
                'class' => 'yii\db\Connection',
                'dsn' => $this->getDsn($includeDatabaseName),
                'username' => $this->username,
                'password' => $this->password,
                'charset' => $this->extraDbConfig['charset'] ?? 'utf8',
            ],
        );
    }

    public function isFixed($attribute): bool
    {
        return in_array($attribute, $this->fixedAttributes);
    }

    public function getIncompleteFixedConfig(): array
    {
        $requiredAttributes = array_values(array_diff([
            'hostname',
            'database',
            'username',
        ], $this->fixedAttributes));

        $optionalAttributes = array_filter(array_values(array_diff([
            'port',
            'password',
        ], $this->fixedAttributes)), fn($attribute): bool => !empty($this->{$attribute}));

        return ArrayHelper::merge(
            $this->getAttributes(
                array_intersect(
                    ['username', 'password'],
                    ArrayHelper::merge($requiredAttributes, $optionalAttributes),
                ),
            ),
            !empty(array_intersect(
                ['hostname', 'port', 'database'],
                ArrayHelper::merge($requiredAttributes, $optionalAttributes),
            )
            ) ? ['dsn' => $this->getDsn()] : [],
        );
    }

}
