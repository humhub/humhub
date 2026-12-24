<?php

declare(strict_types=1);

use admin\FunctionalTester;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/**
 * The endpoints of the row details of the administration's tables and of a Space's join
 * requests: who may load them
 */
class RowDetailCest
{
    public function testAdminLoadsTheDetailsAndDialogsOfAUser(FunctionalTester $I): void
    {
        $I->amAdmin();
        $user = User::findOne(['username' => 'User2']);

        $I->sendAjaxGetRequest(Url::to(['/admin/user/detail', 'id' => $user->id]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('data-table-record-detail');
        $I->seeInSource('>Groups</h4>');
        $I->seeInSource('<h5>Account</h5>');
        $I->seeInSource('Username');
        $I->seeInSource('Open account');

        $I->sendAjaxGetRequest(Url::to(['/admin/user/groups', 'id' => $user->id]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('<strong>Groups</strong> of ' . $user->displayName);
        $I->seeInSource('list-modal');

        $I->sendAjaxGetRequest(Url::to(['/admin/user/spaces', 'id' => $user->id]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('<strong>Spaces</strong> of ' . $user->displayName);

        $I->sendAjaxGetRequest(Url::to(['/admin/user/detail', 'id' => 999999]));
        $I->seeResponseCodeIs(404);
    }

    public function testUserCannotLoadTheDetailOfAUser(FunctionalTester $I): void
    {
        $I->amUser3();

        foreach (['detail', 'groups', 'spaces'] as $action) {
            $I->sendAjaxGetRequest(Url::to(['/admin/user/' . $action, 'id' => 2]));
            $I->seeResponseCodeIs(403);
            $I->dontSeeInSource('data-table-record');
        }
    }

    public function testUserManagerCannotLoadTheDetailOfAnAdministrator(FunctionalTester $I): void
    {
        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageUsers());

        foreach (['detail', 'groups', 'spaces'] as $action) {
            $I->sendAjaxGetRequest(Url::to(['/admin/user/' . $action, 'id' => User::findOne(['username' => 'Admin'])->id]));
            $I->seeResponseCodeIs(403);
            $I->dontSeeInSource('data-table-record');
        }

        $I->sendAjaxGetRequest(Url::to(['/admin/user/detail', 'id' => User::findOne(['username' => 'User3'])->id]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('data-table-record-detail');
    }

    public function testGroupManagerLoadsTheApprovalDetailsOfTheirGroupOnly(FunctionalTester $I): void
    {
        $I->amUser2();

        $I->sendAjaxGetRequest(Url::to(['/admin/approval/detail', 'id' => User::findOne(['username' => 'UnapprovedUser'])->id]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('Messages sent');

        $I->sendAjaxGetRequest(Url::to(['/admin/approval/detail', 'id' => User::findOne(['username' => 'UnapprovedNoGroup'])->id]));
        $I->seeResponseCodeIs(404);
        $I->dontSeeInSource('Messages sent');
    }

    public function testSpaceDetailNeedsManageSpaces(FunctionalTester $I): void
    {
        $space = Space::findOne(['id' => 1]);

        $I->amUser3();
        foreach (['detail', 'members'] as $action) {
            $I->sendAjaxGetRequest(Url::to(['/admin/space/' . $action, 'id' => $space->id]));
            $I->seeResponseCodeIs(403);
        }

        $I->switchIdentity('Admin');
        $I->sendAjaxGetRequest(Url::to(['/admin/space/detail', 'id' => $space->id]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('Members');
        $I->seeInSource('Members of these groups are added to this Space automatically');
        $I->seeInSource('Open Space');
        $I->sendAjaxGetRequest(Url::to(['/admin/space/members', 'id' => $space->id]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('<strong>Members</strong> of ' . $space->name);
        $I->seeInSource('Owner');
        $I->sendAjaxGetRequest(Url::to(['/admin/space/detail', 'id' => 999999]));
        $I->seeResponseCodeIs(404);
    }

    public function testSpaceManagerWithoutSettingsLoadsTheSpaceDetail(FunctionalTester $I): void
    {
        // Manage Spaces without Manage Settings: the table's chevrons must open
        $I->loginUserWithoutGroupManagerPermission();
        $I->setGroupPermission(3, new ManageSpaces());

        foreach (['detail', 'members'] as $action) {
            $I->sendAjaxGetRequest(Url::to(['/admin/space/' . $action, 'id' => 1]));
            $I->seeResponseCodeIs(200);
        }
        $I->seeInSource('<strong>Members</strong> of');
    }

    public function testGroupDetailOnlyForThoseWhoManageTheGroup(FunctionalTester $I): void
    {
        $I->amUser3();
        foreach (['detail', 'subgroups', 'managers', 'spaces'] as $action) {
            $I->sendAjaxGetRequest(Url::to(['/admin/group/' . $action, 'id' => 2]));
            $I->seeResponseCodeIs(403);
            $I->dontSeeInSource('data-table-record');
        }

        $I->switchIdentity('Admin');
        $I->sendAjaxGetRequest(Url::to(['/admin/group/detail', 'id' => 2]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('File storage quota');
        $I->seeInSource('Subgroups');
        $I->seeInSource('Group managers');
        $I->seeInSource('Default Spaces');
        $I->seeInSource('Selectable at registration');
        $I->seeInSource('Open group settings');
        $I->sendAjaxGetRequest(Url::to(['/admin/group/subgroups', 'id' => 2]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('<strong>Subgroups</strong> of Users');
        $I->sendAjaxGetRequest(Url::to(['/admin/group/managers', 'id' => 2]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('<strong>Group managers</strong> of Users');
        $I->sendAjaxGetRequest(Url::to(['/admin/group/spaces', 'id' => 2]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('<strong>Default Spaces</strong> of Users');
        $I->sendAjaxGetRequest(Url::to(['/admin/group/detail', 'id' => 999999]));
        $I->seeResponseCodeIs(404);
    }

    public function testApplicantDetailOnlyForAnApplicant(FunctionalTester $I): void
    {
        $space = Space::findOne(['id' => 1]);
        $space->requestMembership(4, 'Sample join request message');

        $I->amAdmin();
        $I->sendAjaxGetRequest(Url::to(['/space/manage/member/applicant-detail', 'cguid' => $space->guid, 'userId' => 4]));
        $I->seeResponseCodeIs(200);
        $I->seeInSource('Sample join request message');
        $I->seeInSource('Open profile');

        // A member is no applicant
        $member = Membership::findOne(['space_id' => $space->id, 'status' => Membership::STATUS_MEMBER]);
        $I->sendAjaxGetRequest(Url::to(['/space/manage/member/applicant-detail', 'cguid' => $space->guid, 'userId' => $member->user_id]));
        $I->seeResponseCodeIs(404);

        // A member who is no Space admin (User2, a member of Space 1 in the fixtures) may not see it
        $I->switchIdentity('User2');
        $I->sendAjaxGetRequest(Url::to(['/space/manage/member/applicant-detail', 'cguid' => $space->guid, 'userId' => 4]));
        $I->seeResponseCodeIs(403);
        $I->dontSeeInSource('Sample join request message');
    }
}
