<?php

namespace admin\functional;

use admin\FunctionalTester;
use humhub\models\Setting;
use humhub\modules\admin\models\forms\MailingSettingsForm;
use humhub\modules\admin\permissions\ManageSettings;
use yii\helpers\Url;

class MailingServerCest
{
    public function testMailServerSettingsAreForSystemAdminsOnly(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the mail server settings are reserved for system administrators');

        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageSettings());

        $I->amOnRoute('/admin/setting/basic');
        $I->seeResponseCodeIs(200);

        $I->amOnRoute('/admin/setting/mailing-server');
        $I->seeResponseCodeIs(403);

        $I->amOnRoute('/admin/setting/mailing-server-test');
        $I->seeResponseCodeIs(403);

        $I->sendAjaxPostRequest(Url::toRoute(['/admin/setting/mailing-server']), ['MailingSettingsForm' => [
            'transportType' => MailingSettingsForm::TRANSPORT_DSN,
            'dsn' => 'sendmail://default',
            'systemEmailAddress' => 'social@example.com',
            'systemEmailName' => 'My Social Network',
        ]]);
        $I->seeResponseCodeIs(403);
        $I->dontSeeRecord(Setting::class, ['module_id' => 'base', 'name' => 'mailerDsn']);

        $I->amAdmin(true);
        $I->amOnRoute('/admin/setting/mailing-server');
        $I->seeResponseCodeIs(200);
        $I->see('Mail Transport Type');
    }

    public function testDsnWithCommandIsRejected(FunctionalTester $I): void
    {
        $I->wantTo('ensure that a DSN running a command on the server cannot be saved');

        $I->amAdmin();
        $I->sendAjaxPostRequest(Url::toRoute(['/admin/setting/mailing-server']), ['MailingSettingsForm' => [
            'transportType' => MailingSettingsForm::TRANSPORT_DSN,
            'dsn' => 'sendmail://default?command=/bin/true%20-t',
            'systemEmailAddress' => 'social@example.com',
            'systemEmailName' => 'My Social Network',
        ]]);
        $I->seeResponseCodeIs(200);
        $I->see('The option "command" is not allowed');
        $I->dontSeeRecord(Setting::class, ['module_id' => 'base', 'name' => 'mailerDsn']);
    }
}
