<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\api;

use ApiTester;
use humhub\components\Module;
use humhub\libs\BasePermission;
use humhub\modules\admin\permissions\ManageModules;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\user\components\PermissionManager;
use PHPUnit\Framework\Assert;
use Yii;

/**
 * The rows of the administration's module table (`humhub\modules\admin\controllers\api\ModuleController`,
 * `GET /api/v2/admin/module`): the installed modules, a row's id the module's id. And
 * `POST /api/v2/module/<id>/enable`, which enables a module.
 */
class AdminModuleApiCest
{
    public function testListsTheInstalledModules(ApiTester $I): void
    {
        $I->wantTo('list the installed modules');
        $I->amLoggedInAs(1);
        $modules = Yii::$app->moduleManager->getModules();

        $I->sendGet('admin/module', ['pageSize' => 100]);

        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['total' => count($modules)]);
        $ids = $I->grabDataFromResponseByJsonPath('$.results[*].id');
        Assert::assertEqualsCanonicalizing(array_slice(array_keys($modules), 0, 100), $ids);
    }

    public function testFiltersAndSorts(ApiTester $I): void
    {
        $I->amLoggedInAs(1);
        $disabled = array_keys(array_filter(Yii::$app->moduleManager->getModules(), static fn($module): bool => !$module->getIsEnabled()));

        $I->sendGet('admin/module', ['status' => 'disabled', 'pageSize' => 100]);
        $I->seeResponseContainsJson(['total' => count($disabled)]);
        foreach ($I->grabDataFromResponseByJsonPath('$.results[*].cells.status[0].value') as $status) {
            Assert::assertSame('disabled', $status);
        }

        $I->sendGet('admin/module', ['sort' => 'name', 'pageSize' => 100]);
        $names = $I->grabDataFromResponseByJsonPath('$.results[*].cells.name.text');
        $sorted = $names;
        usort($sorted, 'strnatcasecmp');
        Assert::assertSame($sorted, $names);

        $I->sendGet('admin/module', ['status' => 'unknown']);
        $I->seeResponseCodeIs(422);

        // No update check: the page asks the marketplace nothing
        $I->sendGet('admin/module', ['update' => 'available']);
        $I->seeResponseCodeIs(422);
    }

    public function testRequiresTheModuleAdministration(ApiTester $I): void
    {
        $I->amLoggedInAs(2);
        $I->sendGet('admin/module');
        $I->seeResponseCodeIs(403);
    }

    public function testAnswersTheConfigurationPageOnlyToThoseWhoMayManageSettings(ApiTester $I): void
    {
        $I->wantTo('get the configuration page of an enabled module only with Manage Settings');
        // An enabled module with a configuration page; enabling an enabled module answers its state
        Yii::$app->setModule('sample-configurable', new class ('sample-configurable', Yii::$app) extends Module {
            public function getConfigUrl()
            {
                return '/sample-configurable/config';
            }
        });
        $permissions = new PermissionManager();
        $permissions->setGroupState(3, ManageModules::class, BasePermission::STATE_ALLOW);

        try {
            $I->amLoggedInAs(3);
            $rawToken = Yii::$app->security->generateRandomString();
            $I->setCookie('_csrf', $rawToken);
            $I->haveHttpHeader('X-CSRF-Token', Yii::$app->security->maskToken($rawToken));

            $I->sendPost('module/sample-configurable/enable');
            $I->seeResponseCodeIs(200);
            $I->seeResponseContainsJson(['id' => 'sample-configurable', 'isEnabled' => true, 'configUrl' => null]);

            $permissions->setGroupState(3, ManageSettings::class, BasePermission::STATE_ALLOW);
            Yii::$app->user->getPermissionManager()->clear();
            $I->sendPost('module/sample-configurable/enable');
            $I->seeResponseCodeIs(200);
            $I->seeResponseContainsJson(['configUrl' => '/sample-configurable/config']);
        } finally {
            Yii::$app->setModule('sample-configurable', null);
            $permissions->setGroupState(3, ManageModules::class, null);
            $permissions->setGroupState(3, ManageSettings::class, null);
        }
    }
}
