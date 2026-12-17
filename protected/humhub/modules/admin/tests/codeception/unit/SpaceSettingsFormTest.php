<?php

namespace tests\codeception\unit\modules\admin;

use humhub\modules\admin\models\forms\SpaceSettingsForm;
use humhub\modules\space\models\Space;
use humhub\modules\stream\actions\Stream;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class SpaceSettingsFormTest extends HumHubDbTestCase
{
    private function createForm(): SpaceSettingsForm
    {
        $form = new SpaceSettingsForm(['settingsManager' => Yii::$app->getModule('space')->settings]);
        $form->loadBySettings();
        // The form always sends a sort order; the fallback of loadBySettings() is not one of the options
        $form->defaultStreamSort = Stream::SORT_CREATED_AT;

        return $form;
    }

    public function testVisibleSpaceCanBeAddedAsDefaultSpace()
    {
        // Space 1 is visible to registered users and not a default space
        $this->becomeUser('User2');
        $space = Space::findOne(['id' => 1]);
        $this->assertEquals(0, $space->auto_add_new_members);

        $this->assertTrue($this->saveDefaultSpaces([$space->guid]));
        $this->assertEquals(1, Space::findOne(['id' => 1])->auto_add_new_members);
    }

    public function testInvisibleSpaceCannotBeAddedAsDefaultSpace()
    {
        // Space 5 is private and User2 is not a member
        $this->becomeUser('User2');
        Space::findOne(['id' => 5])->updateAttributes(['auto_add_new_members' => 0]);

        $form = $this->createForm();
        $this->assertTrue($form->load(['SpaceSettingsForm' => ['defaultSpaceGuid' => [Space::findOne(['id' => 5])->guid]]]));
        $this->assertFalse($form->save());
        $this->assertTrue($form->hasErrors('defaultSpaceGuid'));
        $this->assertEquals(0, Space::findOne(['id' => 5])->auto_add_new_members);
    }

    public function testInvisibleSpaceCannotBeAddedInANestedList()
    {
        $this->becomeUser('User2');
        Space::findOne(['id' => 5])->updateAttributes(['auto_add_new_members' => 0]);

        $this->assertFalse($this->saveDefaultSpaces([[Space::findOne(['id' => 1])->guid, Space::findOne(['id' => 5])->guid]]));
        $this->assertEquals(0, Space::findOne(['id' => 1])->auto_add_new_members);
        $this->assertEquals(0, Space::findOne(['id' => 5])->auto_add_new_members);
    }

    public function testInvisibleDefaultSpaceCanBeKeptAndRemoved()
    {
        // Space 5 is private, already a default space, and User2 is not a member
        $this->becomeUser('User2');
        $privateSpace = Space::findOne(['id' => 5]);
        $this->assertEquals(1, $privateSpace->auto_add_new_members);

        $this->assertTrue($this->saveDefaultSpaces([$privateSpace->guid]));
        $this->assertEquals(1, Space::findOne(['id' => 5])->auto_add_new_members);

        $this->assertTrue($this->saveDefaultSpaces([Space::findOne(['id' => 1])->guid]));
        $this->assertEquals(0, Space::findOne(['id' => 5])->auto_add_new_members);
    }

    public function testSystemAdminCanAddPrivateSpaceAsDefaultSpace()
    {
        // AdminNotMember is a system administrator and not a member of the private Space 5
        $this->becomeUser('AdminNotMember');
        Space::findOne(['id' => 5])->updateAttributes(['auto_add_new_members' => 0]);

        $this->assertTrue($this->saveDefaultSpaces([Space::findOne(['id' => 5])->guid]));
        $this->assertEquals(1, Space::findOne(['id' => 5])->auto_add_new_members);
    }

    private function saveDefaultSpaces(array $spaceGuids): bool
    {
        $form = $this->createForm();
        $this->assertTrue($form->load(['SpaceSettingsForm' => ['defaultSpaceGuid' => $spaceGuids]]));

        return $form->save();
    }
}
