<?php

declare(strict_types=1);

namespace tests\codeception\unit;

use humhub\components\SettingsManager;
use humhub\modules\ldap\models\LdapSettings;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class LdapSettingsTest extends HumHubDbTestCase
{
    protected function _before(): void
    {
        parent::_before();

        $settings = $this->getSettings();
        $settings->set('enabled', 0);
        $settings->set('hostname', 'ldap.example.com');
        $settings->set('port', 389);
        $settings->set('encryption', 'tls');
        $settings->set('disableCertificateChecking', 0);
        $settings->set('username', 'cn=humhub,dc=example,dc=com');
        $settings->set('password', 'secret');
        $settings->set('baseDn', 'dc=example,dc=com');
        $settings->set('userFilter', '(objectClass=person)');
        $settings->set('usernameAttribute', 'uid');
        $settings->set('emailAttribute', 'mail');
        $settings->set('idAttribute', 'uidNumber');
    }

    protected function _after(): void
    {
        unset(Yii::$app->params['fixed-settings']['ldap']['password']);

        parent::_after();
    }

    private function getSettings(): SettingsManager
    {
        return Yii::$app->getModule('ldap')->settings;
    }

    private function createModel(array $data): LdapSettings
    {
        $model = new LdapSettings();
        $model->load($data + [
            'enabled' => '0',
            'hostname' => 'ldap.example.com',
            'port' => '389',
            'encryption' => 'tls',
            'disableCertificateChecking' => '0',
            'username' => 'cn=humhub,dc=example,dc=com',
            'passwordField' => LdapSettings::PASSWORD_FIELD_DUMMY,
            'baseDn' => 'dc=example,dc=com',
            'userFilter' => '(objectClass=person)',
            'usernameAttribute' => 'uid',
            'emailAttribute' => 'mail',
            'idAttribute' => 'uidNumber',
        ], '');

        return $model;
    }

    public function testStoredPasswordIsKeptForTheSameServer(): void
    {
        $model = $this->createModel(['hostname' => ' ldap.example.com ', 'baseDn' => 'ou=people,dc=example,dc=com']);

        $this->assertSame(LdapSettings::PASSWORD_FIELD_DUMMY, $model->passwordField);
        $this->assertTrue($model->validate());
        $this->assertTrue($model->save());
        $this->assertSame('secret', $this->getSettings()->get('password'));
        $this->assertSame('ou=people,dc=example,dc=com', $this->getSettings()->get('baseDn'));
    }

    public static function changedServerProvider(): array
    {
        return [
            'hostname' => [['hostname' => 'ldap.attacker.example']],
            'port' => [['port' => '3899']],
            'encryption' => [['encryption' => '']],
            'certificate checking' => [['disableCertificateChecking' => '1']],
        ];
    }

    /**
     * @dataProvider changedServerProvider
     */
    public function testStoredPasswordIsNotUsedForAnotherServer(array $change): void
    {
        $model = $this->createModel($change);

        $this->assertFalse($model->validate());
        $this->assertTrue($model->hasErrors('passwordField'));
    }

    public function testServerCanBeChangedWithThePasswordEnteredAgain(): void
    {
        $model = $this->createModel(['hostname' => 'ldap.example.org', 'port' => '636', 'encryption' => 'ssl', 'passwordField' => 'new-secret']);

        $this->assertTrue($model->validate());
        $this->assertTrue($model->save());
        $this->assertSame('ldap.example.org', $this->getSettings()->get('hostname'));
        $this->assertSame('new-secret', $this->getSettings()->get('password'));
    }

    public function testFixedPasswordIsNotUsedForAnotherServer(): void
    {
        Yii::$app->params['fixed-settings']['ldap']['password'] = 'fixed-secret';

        $this->assertTrue($this->createModel(['passwordField' => 'anything'])->validate());

        foreach (['new-secret', LdapSettings::PASSWORD_FIELD_DUMMY] as $password) {
            $model = $this->createModel(['hostname' => 'ldap.attacker.example', 'passwordField' => $password]);

            $this->assertFalse($model->validate(), $password);
            $this->assertTrue($model->hasErrors('passwordField'), $password);
        }
    }
}
