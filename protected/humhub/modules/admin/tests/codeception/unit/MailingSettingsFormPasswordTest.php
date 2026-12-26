<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\admin;

use humhub\modules\admin\models\forms\MailingSettingsForm;
use humhub\modules\installer\forms\MailingSettingsForm as InstallerMailingSettingsForm;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class MailingSettingsFormPasswordTest extends HumHubDbTestCase
{
    private const PASSWORD_PLACEHOLDER = '---invisible---';

    protected function _before()
    {
        parent::_before();

        $settings = Yii::$app->settings;
        $settings->set('mailerTransportType', MailingSettingsForm::TRANSPORT_SMTP);
        $settings->set('mailerHostname', 'smtp.example.com');
        $settings->set('mailerPort', 587);
        $settings->set('mailerUseSmtps', false);
        $settings->set('mailerAllowSelfSignedCerts', false);
        $settings->set('mailerUsername', 'mailer');
        $settings->set('mailerPassword', 'secret');
    }

    protected function _after()
    {
        unset(Yii::$app->params['fixed-settings']['base']['mailerPassword']);

        parent::_after();
    }

    private function createForm(array $data, string $class = MailingSettingsForm::class): MailingSettingsForm
    {
        /** @var MailingSettingsForm $form */
        $form = new $class();
        $form->load($data + [
            'systemEmailAddress' => 'social@example.com',
            'systemEmailName' => 'HumHub',
            'transportType' => MailingSettingsForm::TRANSPORT_SMTP,
            'hostname' => 'smtp.example.com',
            'port' => '587',
            'useSmtps' => '0',
            'allowSelfSignedCerts' => '0',
            'username' => 'mailer',
            'password' => self::PASSWORD_PLACEHOLDER,
        ], '');

        return $form;
    }

    public function testStoredPasswordIsKeptForTheSameServer(): void
    {
        $form = $this->createForm(['username' => 'other-mailer', 'systemEmailName' => 'Network']);

        $this->assertTrue($form->validate());
        $this->assertTrue($form->save());
        $this->assertSame('secret', Yii::$app->settings->get('mailerPassword'));
        $this->assertSame('other-mailer', Yii::$app->settings->get('mailerUsername'));
    }

    public static function changedServerProvider(): array
    {
        return [
            'hostname' => [['hostname' => 'smtp.attacker.example']],
            'port' => [['port' => '2525']],
            'smtps' => [['useSmtps' => '1']],
            'self-signed certificates' => [['useSmtps' => '1', 'allowSelfSignedCerts' => '1']],
        ];
    }

    /**
     * @dataProvider changedServerProvider
     */
    public function testStoredPasswordIsNotUsedForAnotherServer(array $change): void
    {
        $form = $this->createForm($change);
        $this->assertFalse($form->validate());
        $this->assertTrue($form->hasErrors('password'));

        // The mail test of the web installer uses the stored password for the placeholder as well
        $form = $this->createForm($change, InstallerMailingSettingsForm::class);
        $this->assertFalse($form->validate());
        $this->assertTrue($form->hasErrors('password'));
    }

    public function testServerCanBeChangedWithThePasswordEnteredAgain(): void
    {
        $form = $this->createForm(['hostname' => 'smtp.example.org', 'port' => '465', 'useSmtps' => '1', 'password' => 'new-secret']);

        $this->assertTrue($form->validate());
        $this->assertTrue($form->save());
        $this->assertSame('smtp.example.org', Yii::$app->settings->get('mailerHostname'));
        $this->assertSame('new-secret', Yii::$app->settings->get('mailerPassword'));
    }

    public function testOtherTransportsAreNotChecked(): void
    {
        $form = $this->createForm(['transportType' => MailingSettingsForm::TRANSPORT_FILE, 'hostname' => 'smtp.attacker.example']);

        $this->assertTrue($form->validate());
        $this->assertTrue($form->save());
        $this->assertSame('smtp.example.com', Yii::$app->settings->get('mailerHostname'));

        // Switching back to SMTP does not allow to change the server without the password either
        $this->assertFalse($this->createForm(['hostname' => 'smtp.attacker.example'])->validate());
    }

    public function testFixedPasswordIsNotUsedForAnotherServer(): void
    {
        Yii::$app->params['fixed-settings']['base']['mailerPassword'] = 'fixed-secret';

        $this->assertTrue($this->createForm(['password' => ''])->validate());

        foreach (['', 'new-secret', self::PASSWORD_PLACEHOLDER] as $password) {
            $form = $this->createForm(['hostname' => 'smtp.attacker.example', 'password' => $password]);

            $this->assertFalse($form->validate(), $password);
            $this->assertTrue($form->hasErrors('password'), $password);
        }
    }
}
