<?php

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
}
