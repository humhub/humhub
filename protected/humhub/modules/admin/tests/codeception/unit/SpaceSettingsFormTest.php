<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\admin;

use humhub\modules\admin\models\forms\SpaceSettingsForm;
use humhub\modules\content\actions\Stream;
use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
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

    public function testPrivateDefaultVisibilityKeepsTheStoredDependentDefaults(): void
    {
        $form = $this->createForm();
        $form->defaultVisibility = Space::VISIBILITY_REGISTERED_ONLY;
        $form->defaultJoinPolicy = Space::JOIN_POLICY_FREE;
        $form->defaultContentVisibility = Content::VISIBILITY_PUBLIC;
        $this->assertTrue($form->save());

        // The browser does not send the two locked (disabled) fields: only the visibility is loaded
        $form = $this->createForm();
        $this->assertFalse($form->isPrivateDefaultVisibility());
        $this->assertTrue($form->load(['SpaceSettingsForm' => ['defaultVisibility' => (string)Space::VISIBILITY_NONE]]));
        $this->assertTrue($form->isPrivateDefaultVisibility());
        $this->assertTrue($form->save());

        $form = $this->createForm();
        $this->assertSame(Space::VISIBILITY_NONE, $form->defaultVisibility);
        $this->assertTrue($form->isPrivateDefaultVisibility());
        $this->assertSame(Space::JOIN_POLICY_FREE, $form->defaultJoinPolicy);
        $this->assertSame(Content::VISIBILITY_PUBLIC, $form->defaultContentVisibility);
    }

    public function testPublicDefaultVisibilityKeepsTheChosenDefaults(): void
    {
        $form = $this->createForm();
        $this->assertTrue($form->load(['SpaceSettingsForm' => [
            'defaultVisibility' => (string)Space::VISIBILITY_REGISTERED_ONLY,
            'defaultJoinPolicy' => (string)Space::JOIN_POLICY_FREE,
            'defaultContentVisibility' => (string)Content::VISIBILITY_PUBLIC,
        ]]));
        $this->assertTrue($form->save());

        $form = $this->createForm();
        $this->assertSame(Space::VISIBILITY_REGISTERED_ONLY, $form->defaultVisibility);
        $this->assertSame(Space::JOIN_POLICY_FREE, $form->defaultJoinPolicy);
        $this->assertSame(Content::VISIBILITY_PUBLIC, $form->defaultContentVisibility);
    }

    public function testVisibleSpaceCanBeAddedAsDefaultSpace(): void
    {
        // Space 1 is visible to registered users and not a default space
        $this->becomeUser('User2');
        $space = Space::findOne(['id' => 1]);
        $this->assertEquals(0, $space->auto_add_new_members);

        $this->assertTrue($this->saveDefaultSpaces([$space->guid]));
        $this->assertEquals(1, Space::findOne(['id' => 1])->auto_add_new_members);
    }

    public function testInvisibleSpaceCannotBeAddedAsDefaultSpace(): void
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

    public function testInvisibleSpaceCannotBeAddedInANestedList(): void
    {
        $this->becomeUser('User2');
        Space::findOne(['id' => 5])->updateAttributes(['auto_add_new_members' => 0]);

        $this->assertFalse($this->saveDefaultSpaces([[Space::findOne(['id' => 1])->guid, Space::findOne(['id' => 5])->guid]]));
        $this->assertEquals(0, Space::findOne(['id' => 1])->auto_add_new_members);
        $this->assertEquals(0, Space::findOne(['id' => 5])->auto_add_new_members);
    }

    public function testInvisibleDefaultSpaceCanBeKeptAndRemoved(): void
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

    public function testSystemAdminCanAddPrivateSpaceAsDefaultSpace(): void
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
