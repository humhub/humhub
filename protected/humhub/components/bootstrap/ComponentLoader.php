<?php

namespace humhub\components\bootstrap;

use humhub\components\InstallationState;
use humhub\components\mail\Mailer;
use humhub\modules\admin\models\forms\AuthenticationSettingsForm;
use humhub\modules\admin\models\forms\MailingSettingsForm;
use Yii;
use yii\base\BootstrapInterface;
use yii\helpers\ArrayHelper;
use yii\log\Logger;
use yii\web\Application;

class ComponentLoader implements BootstrapInterface
{
    private static array $loadedComponents = [];

    public function bootstrap($app): void
    {
        if (!$app) {
            return;
        }

        $this->setMailerConfig($app);
        $this->setUserConfig($app);
        $this->setParams($app);
    }

    public static function isFixed($component)
    {
        return !ArrayHelper::keyExists($component, self::$loadedComponents);
    }

    private function updateComponentDefinition($app, string $component, $definition): void
    {
        self::$loadedComponents[$component] = true;

        $app->set(
            $component,
            ArrayHelper::merge($this->getComponentDefinition($app, $component), $definition),
        );
    }

    private function getComponentDefinition($app, string $component, $property = null)
    {
        if ($property !== null) {
            return ArrayHelper::getValue($app->components, [$component, $property]);
        }
        return ArrayHelper::getValue($app->components, $component, []);
    }

    private function setMailerConfig($app): void
    {
        $transportType = $app->settings->get('mailerTransportType', MailingSettingsForm::TRANSPORT_PHP);

        // Check if Test environment
        if ($this->getComponentDefinition($app, 'mailer', 'class') !== Mailer::class) {
            $app->mailer->useFileTransport = true;
            return;
        }

        if ($transportType === MailingSettingsForm::TRANSPORT_FILE) {
            $definition = [
                'transport' => ['dsn' => 'native://default'],
                'useFileTransport' => true,
            ];

            $this->updateComponentDefinition($app, 'mailer', $definition);
        } elseif (in_array($transportType, [MailingSettingsForm::TRANSPORT_SMTP, MailingSettingsForm::TRANSPORT_PHP, MailingSettingsForm::TRANSPORT_DSN])) {
            $definition = [];

            if ($transportType === MailingSettingsForm::TRANSPORT_SMTP) {
                if ($app->settings->get('mailerHostname')) {
                    $definition['transport']['host'] = $app->settings->get('mailerHostname');
                }
                if ($app->settings->get('mailerPort')) {
                    $definition['transport']['port'] = (int)$app->settings->get('mailerPort');
                } else {
                    $definition['transport']['port'] = 25;
                }
                if ($app->settings->get('mailerUsername')) {
                    $definition['transport']['username'] = $app->settings->get('mailerUsername');
                }
                if ($app->settings->get('mailerPassword')) {
                    $definition['transport']['password'] = $app->settings->get('mailerPassword');
                }

                if ((empty($app->settings->get('mailerUseSmtps')))) {
                    $definition['transport']['scheme'] = 'smtp';
                } else {
                    $definition['transport']['scheme'] = 'smtps';
                    if (!empty($app->settings->get('mailerAllowSelfSignedCerts'))) {
                        $definition['transport']['options'] = ['verify_peer' => false];
                    }
                }

            } elseif ($transportType === MailingSettingsForm::TRANSPORT_PHP) {
                $definition['transport']['dsn'] = 'native://default';
            } elseif ($transportType === MailingSettingsForm::TRANSPORT_DSN) {
                $dsn = $app->settings->get('mailerDsn');

                // A command for the sendmail transport can only be set in the configuration file,
                // a DSN with it stored before (e.g. by an older version) is not used
                if (!$app->settings->isFixed('mailerDsn') && MailingSettingsForm::dsnHasCommand((string)$dsn)) {
                    Yii::error('The mailer DSN of the e-mail settings has the option "command", which is not allowed. E-mails are saved as files instead of being sent, until the setting is changed.', 'base');
                    $definition = [
                        'transport' => ['dsn' => 'native://default'],
                        'useFileTransport' => true,
                    ];
                } else {
                    $definition['transport']['dsn'] = $dsn;
                }
            }

            $this->updateComponentDefinition($app, 'mailer', $definition);
        }
    }

    private function setUserConfig($app): void
    {
        if ($app->has('user', true)) {
            $app->log->logger->log('`user` component should not be instantiated before settings are loaded.', Logger::LEVEL_WARNING);
        } else {
            if ($app instanceof Application) {
                $definition = [
                    'enableSession' => $app->installationState->hasState(InstallationState::STATE_INSTALLED),
                ];
            } else {
                $definition = [];
            }

            if ($authTimeout = AuthenticationSettingsForm::instance()->defaultUserIdleTimeoutSec) {
                $definition['authTimeout'] = $authTimeout;
            }
            $this->updateComponentDefinition($app, 'user', $definition);
        }
    }

    protected function setParams($app)
    {
        $app->name = (string) $app->settings->get('name');
    }
}
