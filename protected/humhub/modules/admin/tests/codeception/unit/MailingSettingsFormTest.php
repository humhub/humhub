<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\admin;

use humhub\modules\admin\models\forms\MailingSettingsForm;
use humhub\modules\installer\forms\MailingSettingsForm as InstallerMailingSettingsForm;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class MailingSettingsFormTest extends HumHubDbTestCase
{
    protected function _after()
    {
        unset(Yii::$app->params['fixed-settings']['base']['mailerDsn']);

        parent::_after();
    }

    private function createForm(string $dsn, string $class = MailingSettingsForm::class): MailingSettingsForm
    {
        /** @var MailingSettingsForm $form */
        $form = new $class();
        $form->load([
            'transportType' => MailingSettingsForm::TRANSPORT_DSN,
            'dsn' => $dsn,
            'systemEmailAddress' => 'social@example.com',
            'systemEmailName' => 'HumHub',
        ], '');

        return $form;
    }

    public static function dsnWithCommandProvider(): array
    {
        return [
            'plain' => ['sendmail://default?command=/bin/true%20-t'],
            'bs' => ['sendmail://default?command=/bin/true%20-bs'],
            'sendmail+smtp' => ['sendmail+smtp://default?command=/bin/true%20-bs'],
            'encoded name' => ['sendmail://default?%63ommand=/bin/true%20-t'],
            'leading space in name' => ['sendmail://default?%20command=/bin/true%20-t'],
            'array' => ['sendmail://default?command[]=/bin/true%20-t'],
            'second option' => ['sendmail://default?foo=bar&command=/bin/true%20-t'],
            'empty' => ['sendmail://default?command='],
            'failover' => ['failover(smtp://mail.example.com sendmail://default?command=/bin/true%20-t)'],
            'roundrobin' => ['roundrobin(sendmail://default?command=/bin/true%20-t smtp://mail.example.com)'],
            'nested' => ['failover(smtp://mail.example.com roundrobin(smtp://mail.example.org sendmail://default?command=/bin/true%20-t))'],
            'other scheme' => ['smtp://mail.example.com?command=/bin/true%20-t'],
        ];
    }

    /**
     * @dataProvider dsnWithCommandProvider
     */
    public function testDsnWithCommandIsRejected(string $dsn): void
    {
        $this->assertTrue(MailingSettingsForm::dsnHasCommand($dsn));

        $form = $this->createForm($dsn);
        $this->assertFalse($form->validate());
        $this->assertTrue($form->hasErrors('dsn'));

        // The mail test of the web installer validates the same form
        $form = $this->createForm($dsn, InstallerMailingSettingsForm::class);
        $this->assertFalse($form->validate());
        $this->assertTrue($form->hasErrors('dsn'));
    }

    public static function dsnWithoutCommandProvider(): array
    {
        return [
            'sendmail' => ['sendmail://default'],
            'sendmail+smtp' => ['sendmail+smtp://default'],
            'smtp' => ['smtp://user:pass@smtp.example.com:25'],
            'smtp with options' => ['smtp://smtp.example.com:25?verify_peer=0&local_domain=example.com'],
            'api' => ['mailgun+api://KEY:DOMAIN@default'],
            'failover' => ['failover(smtp://mail.example.com sendmail://default)'],
            'password with command' => ['smtp://user:command%3Dx@smtp.example.com'],
        ];
    }

    /**
     * @dataProvider dsnWithoutCommandProvider
     */
    public function testDsnWithoutCommandIsAccepted(string $dsn): void
    {
        $this->assertFalse(MailingSettingsForm::dsnHasCommand($dsn));

        $form = $this->createForm($dsn);
        $this->assertTrue($form->validate(), implode(' ', $form->getFirstErrors()));
    }

    public function testMalformedDsnHasNoCommand(): void
    {
        // Symfony Mailer cannot use such a DSN at all, so it cannot run a command either
        $this->assertFalse(MailingSettingsForm::dsnHasCommand('not a dsn'));
        $this->assertFalse(MailingSettingsForm::dsnHasCommand('failover('));
        $this->assertFalse(MailingSettingsForm::dsnHasCommand(''));
    }

    public function testFixedDsnWithCommandIsAccepted(): void
    {
        $fixedDsn = 'sendmail://default?command=/usr/sbin/sendmail%20-t%20-i';
        Yii::$app->params['fixed-settings']['base']['mailerDsn'] = $fixedDsn;

        // A DSN from the configuration file is trusted
        $this->assertTrue($this->createForm($fixedDsn)->validate());

        // Only that one, not another one posted instead
        $this->assertFalse($this->createForm('sendmail://default?command=/bin/true%20-t')->validate());
    }
}
