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
use PHPUnit\Framework\Assert;
use yii\helpers\Url;

class CreateSpaceCest
{
    public function testCreatorGetsModulesStep(FunctionalTester $I): void
    {
        $I->wantTo('ensure the creator of a space gets the modules step after the creation');

        // User1 is in group 2 which may create spaces then, but is no system admin
        $I->setGroupPermission(2, CreatePublicSpace::class);
        $I->amUser1();
        $I->sendAjaxPostRequest(Url::to(['/space/create/create']), ['Space' => [
            'name' => 'New Space',
            'visibility' => Space::VISIBILITY_REGISTERED_ONLY,
            'join_policy' => Space::JOIN_POLICY_APPLICATION,
        ]]);
        $I->seeResponseCodeIs(200);
        $space = Space::findOne(['name' => 'New Space']);
        Assert::assertNotNull($space);
        // Without installable modules the step continues with the invitation of members
        $I->see('Invite members');

        $I->amOnRoute('/space/create/modules', ['space_id' => $space->id]);
        $I->seeResponseCodeIs(200);
        $I->see('Invite members');
    }

    public function testModulesStepRequiresSpaceAdmin(FunctionalTester $I): void
    {
        $I->wantTo('ensure only admins of a space get the modules step of the space creation');

        // Space 5 is private: Admin is its owner, User1 a member, User2 not a member
        $I->amUser1();
        $I->amOnRoute('/space/create/modules', ['space_id' => 5]);
        $I->seeResponseCodeIs(403);
        $I->dontSee('Invite members');

        $I->amUser2(true);
        $I->amOnRoute('/space/create/modules', ['space_id' => 5]);
        $I->seeResponseCodeIs(403);

        $I->amOnRoute('/space/create/modules', ['space_id' => 999]);
        $I->seeResponseCodeIs(404);

        $I->amAdmin(true);
        $I->amOnRoute('/space/create/modules', ['space_id' => 5]);
        $I->seeResponseCodeIs(200);
        $I->see('Invite members');
    }
}
