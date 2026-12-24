<?php

namespace humhub\modules\admin\models\forms;

use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\NullTransport;
use Symfony\Component\Mailer\Transport\TransportFactoryInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Yii;
use yii\base\Model;

/**
 * MailingSettingsForm
 *
 * @since 0.5
 */
class MailingSettingsForm extends Model
{
    public const TRANSPORT_SMTP = 'smtp';
    public const TRANSPORT_FILE = 'file';
    public const TRANSPORT_DSN = 'dsn';
    public const TRANSPORT_PHP = 'php';
    public const TRANSPORT_CONFIG = 'config';

    public $systemEmailAddress;
    public $systemEmailName;
    public $systemEmailReplyTo;
    public $transportType;

    public $dsn;
    public $hostname;
    public $username;
    public $password;
    public $port;
    public $useSmtps;
    public $allowSelfSignedCerts;
    public $showNameInsteadOfLogo;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();

        $settingsManager = Yii::$app->settings;
        $this->transportType = $settingsManager->get('mailerTransportType');
        $this->dsn = $settingsManager->get('mailerDsn');
        $this->hostname = $settingsManager->get('mailerHostname');
        $this->username = $settingsManager->get('mailerUsername');
        if ($settingsManager->get('mailerPassword') != '') {
            $this->password = '---invisible---';
        }

        $this->useSmtps = (bool)$settingsManager->get('mailerUseSmtps');
        $this->port = $settingsManager->get('mailerPort');
        $this->allowSelfSignedCerts = (bool)$settingsManager->get('mailerAllowSelfSignedCerts');
        $this->systemEmailAddress = $settingsManager->get('mailerSystemEmailAddress');
        $this->systemEmailName = $settingsManager->get('mailerSystemEmailName');
        $this->systemEmailReplyTo = $settingsManager->get('mailerSystemEmailReplyTo');
        $this->showNameInsteadOfLogo = (bool)$settingsManager->get('showNameInsteadOfLogo');
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['transportType', 'systemEmailAddress', 'systemEmailName'], 'required'],
            ['transportType', 'in', 'range' => (array_keys($this->getTransportTypes()))],
            [['allowSelfSignedCerts', 'useSmtps', 'showNameInsteadOfLogo'], 'boolean'],
            ['systemEmailAddress', 'email'],
            ['port', 'integer', 'min' => 1, 'max' => 65535],
            [['hostname', 'port'], 'required', 'when' => fn($model): bool => $model->transportType === self::TRANSPORT_SMTP],
            ['dsn', 'required', 'when' => fn($model): bool => $model->transportType === self::TRANSPORT_DSN],
            ['dsn', 'validateDsn', 'when' => fn($model): bool => $model->transportType === self::TRANSPORT_DSN],
            [['transportType', 'hostname', 'username', 'password', 'systemEmailAddress', 'systemEmailName', 'systemEmailReplyTo'], 'string', 'max' => 255],
            ['password', 'validateStoredPassword', 'skipOnEmpty' => false, 'when' => fn($model): bool => $model->transportType === self::TRANSPORT_SMTP],
        ];
    }

    /**
     * Validates the custom DSN: the option `command` of the `sendmail` transport runs a command on the server,
     * so it can only be set in the configuration file.
     *
     * @param string $attribute
     */
    public function validateDsn($attribute): void
    {
        $settingsManager = Yii::$app->settings;

        // A DSN fixed in the configuration file is trusted, but only that one
        if ($settingsManager->isFixed('mailerDsn') && $this->$attribute === $settingsManager->get('mailerDsn')) {
            return;
        }

        if (static::dsnHasCommand((string)$this->$attribute)) {
            $this->addError($attribute, Yii::t('AdminModule.settings', 'The option "command" is not allowed in the DSN. A sendmail command can only be set in the configuration file.'));
        }
    }

    /**
     * Checks whether a mailer DSN has the option `command`, which makes the `sendmail` transport of Symfony Mailer
     * run the given command on the server.
     *
     * The DSN is parsed by Symfony Mailer itself, so nested DSNs (e.g. `failover(...)`) and encoded option names
     * are found as well. A DSN that Symfony Mailer cannot parse cannot run a command either.
     *
     * @param string $dsn
     * @return bool
     * @since 1.19.6
     */
    public static function dsnHasCommand(string $dsn): bool
    {
        $factory = new class implements TransportFactoryInterface {
            public bool $hasCommand = false;

            public function create(Dsn $dsn): TransportInterface
            {
                if ($dsn->getOption('command') !== null) {
                    $this->hasCommand = true;
                }

                return new NullTransport();
            }

            public function supports(Dsn $dsn): bool
            {
                return true;
            }
        };

        try {
            (new Transport([$factory]))->fromString($dsn);
        } catch (\Throwable) {
        }

        return $factory->hasCommand;
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'dsn' => Yii::t('AdminModule.settings', 'DSN'),
            'systemEmailAddress' => Yii::t('AdminModule.settings', 'E-Mail sender address'),
            'systemEmailName' => Yii::t('AdminModule.settings', 'E-Mail sender name'),
            'systemEmailReplyTo' => Yii::t('AdminModule.settings', 'E-Mail reply-to'),
            'transportType' => Yii::t('AdminModule.settings', 'Mail Transport Type'),
            'username' => Yii::t('AdminModule.settings', 'Username'),
            'password' => Yii::t('AdminModule.settings', 'Password'),
            'port' => Yii::t('AdminModule.settings', 'Port number'),
            'useSmtps' => Yii::t('AdminModule.settings', 'Use SMTPS'),
            'allowSelfSignedCerts' => Yii::t('AdminModule.settings', 'Allow Self-Signed Certificates?'),
            'showNameInsteadOfLogo' => Yii::t('AdminModule.settings', 'Show network name instead of logo in email header'),
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeHints()
    {
        return [
            'systemEmailReplyTo' => Yii::t('AdminModule.settings', 'Optional. Default reply address for system emails like notifications.'),
            'dsn' => Yii::t('AdminModule.settings', 'e.g. smtps://user:pass@smtp.example.com:port'),
            'port' => Yii::t('AdminModule.settings', 'e.g. 25 (for SMTP) or 465 (for SMTPS)'),
            'hostname' => Yii::t('AdminModule.settings', 'e.g. localhost'),
            'showNameInsteadOfLogo' => Yii::t('AdminModule.settings', 'A dedicated image can be uploaded in the Appearance admin page.'),
        ];
    }

    /**
     * The stored password, which is kept when the placeholder is submitted or when it is fixed in the
     * configuration file, must only be sent to the server it was saved for.
     *
     * @param string $attribute
     */
    public function validateStoredPassword($attribute): void
    {
        $settingsManager = Yii::$app->settings;

        $isFixed = $settingsManager->isFixed('mailerPassword');
        if ((string)$settingsManager->get('mailerPassword') === '' || (!$isFixed && $this->$attribute !== '---invisible---')) {
            return;
        }

        if (
            (string)$this->hostname !== (string)$settingsManager->get('mailerHostname')
            || (int)$this->port !== (int)$settingsManager->get('mailerPort')
            || (bool)$this->useSmtps !== (bool)$settingsManager->get('mailerUseSmtps')
            || (bool)$this->allowSelfSignedCerts !== (bool)$settingsManager->get('mailerAllowSelfSignedCerts')
        ) {
            $this->addError($attribute, $isFixed
                ? Yii::t('AdminModule.settings', 'The password is set in the configuration file and cannot be used with another server or encryption.')
                : Yii::t('AdminModule.settings', 'Please enter the password again to use it with another server or encryption.'));
        }
    }

    /**
     * Saves the form
     *
     * @return bool
     */
    public function save()
    {
        $settingsManager = Yii::$app->settings;

        $systemEmailAddressIsFixedBefore = $settingsManager->isFixed('mailerSystemEmailAddress');
        $settingsManager->set('mailerTransportType', $this->transportType);

        if ($this->transportType === self::TRANSPORT_SMTP) {
            $settingsManager->set('mailerHostname', $this->hostname);
            $settingsManager->set('mailerUsername', $this->username);
            if ($this->password != '---invisible---') {
                $settingsManager->set('mailerPassword', $this->password);
            }
            $settingsManager->set('mailerPort', $this->port);
            $settingsManager->set('mailerUseSmtps', $this->useSmtps);
            $settingsManager->set('mailerAllowSelfSignedCerts', $this->allowSelfSignedCerts);
        } elseif ($this->transportType === self::TRANSPORT_DSN) {
            $settingsManager->set('mailerDsn', $this->dsn);
        }

        if (!$systemEmailAddressIsFixedBefore && !$settingsManager->isFixed('mailerSystemEmailAddress')) {
            // Update it only when it was not fixed before and after current updating
            $settingsManager->set('mailerSystemEmailAddress', $this->systemEmailAddress);
        }
        $settingsManager->set('mailerSystemEmailName', $this->systemEmailName);
        $settingsManager->set('mailerSystemEmailReplyTo', $this->systemEmailReplyTo);
        $settingsManager->set('showNameInsteadOfLogo', $this->showNameInsteadOfLogo);

        return true;
    }

    public function getTransportTypes(): array
    {
        $types = [
            self::TRANSPORT_FILE => Yii::t('AdminModule.settings', 'No Delivery (Debug Mode, Save as file)'),
            self::TRANSPORT_PHP => Yii::t('AdminModule.settings', 'PHP (Use settings of php.ini file)'),
            self::TRANSPORT_SMTP => 'SMTP/SMTPS',
            self::TRANSPORT_DSN => Yii::t('AdminModule.settings', 'Custom DSN'),
            self::TRANSPORT_CONFIG => Yii::t('AdminModule.settings', 'Configuration (Use settings from configuration file)'),
        ];

        // The php transport (native mail()/sendmail) is not offered under Docker,
        // where containers ship no local MTA. As rules() derives the allowed
        // transport range from this method, removing it here also rejects php in
        // validation, not just in the dropdown.
        if (filter_var($_ENV['HUMHUB_DOCKER'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            unset($types[self::TRANSPORT_PHP]);
        }

        return $types;
    }

}
