<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space\tests\codeception\functional;

use FunctionalTester;
use humhub\modules\space\models\Space;
use humhub\modules\space\permissions\CreatePublicSpace;
use yii\helpers\Url;

/**
 * Ensures the "Create Private Spaces" and "Create Public Spaces" permissions also apply
 * to an empty visibility, which would otherwise be stored as private.
 *
 * Space 4 fixture: visibility = Space::VISIBILITY_ALL, User1 is a space admin.
 * User1 is in the group "Users", which has neither of the two permissions.
 */
class SpaceVisibilityPermissionCest
{
    private const SPACE_ID = 4;
    private const USERS_GROUP_ID = 2;

    public function testSpaceAdminCannotMakeSpacePrivateWithoutPermission(FunctionalTester $I): void
    {
        $I->wantTo('ensure a space admin without "Create Private Spaces" cannot make the space private');
        $I->amUser1();

        foreach (['/space/manage/security', '/space/manage/default'] as $route) {
            foreach ([Space::VISIBILITY_NONE, ''] as $visibility) {
                $I->amOnSpace(self::SPACE_ID, $route, [], ['Space' => ['visibility' => $visibility]]);
                $I->seeRecord(Space::class, ['id' => self::SPACE_ID, 'visibility' => Space::VISIBILITY_ALL]);
            }
        }
    }

    public function testGeneralSettingsCanBeSavedWithoutVisibility(FunctionalTester $I): void
    {
        $I->wantTo('ensure the general space settings, which have no visibility field, can still be saved');
        $I->amUser1();

        $I->amOnSpace(self::SPACE_ID, '/space/manage/default', [], ['Space' => ['name' => 'Space 4 renamed']]);
        $I->seeRecord(Space::class, ['id' => self::SPACE_ID, 'name' => 'Space 4 renamed', 'visibility' => Space::VISIBILITY_ALL]);
    }

    public function testUserCannotCreatePrivateSpaceWithoutPermission(FunctionalTester $I): void
    {
        $I->wantTo('ensure a user with "Create Public Spaces" only cannot create a private space');
        $I->setGroupPermission(self::USERS_GROUP_ID, new CreatePublicSpace());
        $I->amUser1();

        foreach ([Space::VISIBILITY_NONE, ''] as $visibility) {
            $I->sendAjaxPostRequest(Url::to(['/space/create/create']), ['Space' => ['name' => 'Private Space', 'visibility' => $visibility]]);
            $I->dontSeeRecord(Space::class, ['name' => 'Private Space']);
        }

        $I->sendAjaxPostRequest(Url::to(['/space/create/create']), ['Space' => ['name' => 'Public Space', 'visibility' => Space::VISIBILITY_REGISTERED_ONLY]]);
        $I->seeRecord(Space::class, ['name' => 'Public Space', 'visibility' => Space::VISIBILITY_REGISTERED_ONLY]);
    }
}
