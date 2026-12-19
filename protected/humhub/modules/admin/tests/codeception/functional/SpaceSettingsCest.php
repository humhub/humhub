<?php

namespace admin\functional;

use admin\FunctionalTester;
use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
use PHPUnit\Framework\Assert;
use Yii;

class SpaceSettingsCest
{
    public function testPrivateDefaultVisibilityLocksTheDependentDefaults(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the private default visibility locks the default join policy and content visibility');

        // Without a stored default visibility the form reads 0, which is the private visibility
        $settings = Yii::$app->getModule('space')->settings;
        $settings->set('defaultVisibility', Space::VISIBILITY_REGISTERED_ONLY);
        $settings->set('defaultJoinPolicy', Space::JOIN_POLICY_FREE);
        $settings->set('defaultContentVisibility', Content::VISIBILITY_PUBLIC);

        $I->amAdmin();
        $I->amOnRoute('/admin/space/settings');
        $I->seeElement('#spacesettingsform-defaultvisibility[data-action-change="admin.space.changeDefaultVisibility"]');
        $I->dontSeeElement('#spacesettingsform-defaultjoinpolicy[disabled]');
        $I->dontSeeElement('#spacesettingsform-defaultcontentvisibility[disabled]');
        $I->seeOptionIsSelected('#spacesettingsform-defaultjoinpolicy', 'Everyone can enter');
        $I->seeOptionIsSelected('#spacesettingsform-defaultcontentvisibility', 'Public');

        $I->amGoingTo('save the private default visibility');
        $I->selectOption('#spacesettingsform-defaultvisibility', (string)Space::VISIBILITY_NONE);
        $I->click('Save', '#space-settings-form');

        $I->expectTo('see the two fields locked with the private values, the stored values being kept');
        $I->seeElement('#spacesettingsform-defaultjoinpolicy[disabled]');
        $I->seeElement('#spacesettingsform-defaultcontentvisibility[disabled]');
        $I->seeOptionIsSelected('#spacesettingsform-defaultjoinpolicy', 'Only by invite');
        $I->seeOptionIsSelected('#spacesettingsform-defaultcontentvisibility', 'Private');
        $I->seeElement('#spacesettingsform-defaultjoinpolicy[data-unlocked-value="' . Space::JOIN_POLICY_FREE . '"]');
        $I->seeElement('#spacesettingsform-defaultcontentvisibility[data-unlocked-value="' . Content::VISIBILITY_PUBLIC . '"]');
        $this->assertSettings(Space::VISIBILITY_NONE, Space::JOIN_POLICY_FREE, Content::VISIBILITY_PUBLIC);

        $I->amGoingTo('switch back to a public default visibility');
        $I->selectOption('#spacesettingsform-defaultvisibility', (string)Space::VISIBILITY_REGISTERED_ONLY);
        $I->click('Save', '#space-settings-form');

        $I->expectTo('see the two fields enabled again with the stored values');
        $I->dontSeeElement('#spacesettingsform-defaultjoinpolicy[disabled]');
        $I->dontSeeElement('#spacesettingsform-defaultcontentvisibility[disabled]');
        $I->dontSeeElement('#spacesettingsform-defaultjoinpolicy[data-unlocked-value]');
        $I->dontSeeElement('#spacesettingsform-defaultcontentvisibility[data-unlocked-value]');
        $I->seeOptionIsSelected('#spacesettingsform-defaultjoinpolicy', 'Everyone can enter');
        $I->seeOptionIsSelected('#spacesettingsform-defaultcontentvisibility', 'Public');
        $this->assertSettings(Space::VISIBILITY_REGISTERED_ONLY, Space::JOIN_POLICY_FREE, Content::VISIBILITY_PUBLIC);
    }

    private function assertSettings(int $visibility, int $joinPolicy, int $contentVisibility): void
    {
        $settings = Yii::$app->getModule('space')->settings;
        $settings->reload();

        Assert::assertEquals($visibility, $settings->get('defaultVisibility'));
        Assert::assertEquals($joinPolicy, $settings->get('defaultJoinPolicy'));
        Assert::assertEquals($contentVisibility, $settings->get('defaultContentVisibility'));
    }
}
