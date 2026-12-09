<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space\tests\codeception\functional;

use FunctionalTester;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use Yii;
use yii\helpers\Url;

class MemberSearchCest
{
    public function testGuestCannotSearchMembers(FunctionalTester $I): void
    {
        $I->wantTo('ensure guests cannot search the members of a public space');

        Yii::$app->getModule('user')->settings->set('auth.allowGuestAccess', 1);
        $I->logout();
        // Without HTML in the Accept header the login is not answered with a redirect
        $I->haveHttpHeader('Accept', 'application/json');

        $this->search($I, 2, 'search', 'User1');

        $I->seeResponseCodeIs(403);
    }

    public function testInvisibleMembersAreNotFound(FunctionalTester $I): void
    {
        $I->wantTo('ensure the member search does not return invisible members');

        $I->amUser1();

        $this->search($I, 3, 'search', 'User2');
        $I->seeResponseCodeIs(200);
        $result = json_decode($I->grabPageSource(), true);
        Assert::assertCount(1, $result);
        Assert::assertFalse($result[0]['disabled']);

        $this->makeInvisible('User2');

        $this->search($I, 3, 'search', 'User2');
        $I->seeResponseCodeIs(200);
        Assert::assertSame([], json_decode($I->grabPageSource(), true));
    }

    public function testInvisibleUsersAreNotFoundForInvite(FunctionalTester $I): void
    {
        $I->wantTo('ensure the invite search does not return invisible users');

        $I->amUser1();
        $this->makeInvisible('User3');

        $this->search($I, 3, 'search-invite', 'User3');

        $I->seeResponseCodeIs(200);
        Assert::assertSame([], json_decode($I->grabPageSource(), true));
    }

    public function testNonMemberCannotSearchHiddenMembers(FunctionalTester $I): void
    {
        $I->wantTo('ensure non-members cannot search the members if they are hidden');

        $this->hideMembers(2);
        $I->amUser3();

        $this->search($I, 2, 'search', 'User1');

        $I->seeResponseCodeIs(403);
    }

    public function testMemberCanSearchHiddenMembers(FunctionalTester $I): void
    {
        $I->wantTo('ensure members can still search other members if they are hidden');

        $this->hideMembers(3);
        $I->amUser1();

        $this->search($I, 3, 'search', 'User2');

        $I->seeResponseCodeIs(200);
        Assert::assertCount(1, json_decode($I->grabPageSource(), true));
    }

    private function search(FunctionalTester $I, int $spaceId, string $action, string $keyword): void
    {
        $I->sendAjaxGetRequest(Url::to([
            '/space/membership/' . $action,
            'cguid' => Space::findOne(['id' => $spaceId])->guid,
            'keyword' => $keyword,
        ]));
    }

    private function makeInvisible(string $username): void
    {
        User::findOne(['username' => $username])->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);
    }

    private function hideMembers(int $spaceId): void
    {
        Space::findOne(['id' => $spaceId])->settings->set('hideMembers', true);
    }
}
