<?php

declare(strict_types=1);

namespace tests\codeception\unit;

use tests\codeception\_support\HumHubDbTestCase;
use humhub\modules\user\models\forms\EditGroupForm;
use humhub\modules\user\models\Group;
use Yii;
use Codeception\Attribute\DataProvider;

class GroupTest extends HumHubDbTestCase
{
    public function testRegistrationGroupsEnabled(): void
    {
        Yii::$app->getModule('user')->settings->set('auth.showRegistrationUserGroup', 1);

        $groups = Group::getRegistrationGroups();
        $this->assertCount(1, $groups);
        $this->assertEquals('Users', $groups[0]->name);

        $adminGroup = Group::getAdminGroup();
        $this->assertEquals(1, $adminGroup->is_admin_group);
        $adminGroup->show_at_registration = 1;
        $this->assertTrue($adminGroup->save());
        // Must be ignored on save by scenario rule
        $this->assertSame(0, $adminGroup->show_at_registration);

        $groups = Group::getRegistrationGroups();
        $this->assertCount(1, $groups);
        $adminGroup->save(false);

        $groups = Group::getRegistrationGroups();
        $this->assertCount(1, $groups);

        // Update moderator group
        Group::findOne(['id' => 3])->updateAttributes(['show_at_registration' => 1]);

        // Make sure the admin group is not contained in registration groups even if show_at_registration is set
        $groups = Group::getRegistrationGroups();
        $this->assertCount(2, $groups);

        $this->assertEquals('Moderators', $groups[0]->name);
        $this->assertEquals('Users', $groups[1]->name);


    }

    public function testRegistrationGroupsDisabled(): void
    {
        Yii::$app->getModule('user')->settings->set('auth.showRegistrationUserGroup', 1);
        Group::findOne(['id' => 2])->updateAttributes(['show_at_registration' => 1]);
        Group::findOne(['id' => 3])->updateAttributes(['show_at_registration' => 1]);
        $this->assertCount(2, Group::getRegistrationGroups());

        Yii::$app->getModule('user')->settings->set('auth.showRegistrationUserGroup', 0);

        $groups = Group::getRegistrationGroups();
        $this->assertCount(1, $groups);
        $this->assertEquals(2, $groups[0]->id);
    }

    /**
     * The form of Administration > Groups sends an empty string when the quota field is left empty
     */
    #[DataProvider('emptyFileQuotaProvider')]
    public function testEmptyFileQuotaIsUnlimited(array $data): void
    {
        $group = new EditGroupForm();
        $this->assertTrue($group->load(['name' => 'Quota group', 'type' => EditGroupForm::TYPE_NORMAL] + $data, ''));
        $this->assertTrue($group->save(), json_encode($group->getErrors()));
        $this->assertSame(0, Group::findOne(['id' => $group->id])->file_quota);
    }

    public static function emptyFileQuotaProvider(): array
    {
        return [
            'not sent' => [[]],
            'empty string' => [['file_quota' => '']],
        ];
    }

    public function testIsProtectedIsNotMassAssignable(): void
    {
        $this->becomeUser('Admin');

        $group = Group::findOne(['name' => 'Moderators']);
        $this->assertTrue($group->load(['name' => 'Moderators', 'is_protected' => 1], ''));
        $this->assertTrue($group->save());
        $this->assertEquals(0, Group::findOne(['id' => $group->id])->is_protected);

        // Set by code only, e.g. by a module
        $group->is_protected = 1;
        $this->assertTrue($group->save());
        $this->assertEquals(1, Group::findOne(['id' => $group->id])->is_protected);

        $this->assertTrue($group->load(['name' => 'Moderators', 'is_protected' => 0], ''));
        $this->assertTrue($group->save());
        $this->assertEquals(1, Group::findOne(['id' => $group->id])->is_protected);

        // The group form of the administration, for Manage Groups holders and group managers
        $form = EditGroupForm::findOne(['id' => $group->id]);
        $this->assertNotContains('is_protected', $form->safeAttributes());
        $form->setScenario(EditGroupForm::SCENARIO_MANAGER);
        $this->assertNotContains('is_protected', $form->safeAttributes());
    }

}
