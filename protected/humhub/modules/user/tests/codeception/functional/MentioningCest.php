<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace user\functional;

use humhub\modules\user\models\fieldtype\Text;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use user\FunctionalTester;
use Yii;

/**
 * The search of the mention autocomplete in the rich text editor
 */
class MentioningCest
{
    public function testUserCarriesTheLineUnderTheName(FunctionalTester $I): void
    {
        $I->wantTo('see the line under a user\'s name as the description of the mention suggestion');

        // The fixtures have no `title` field, only its column with Sara's "Test Master"
        Yii::$app->db->createCommand()->insert(ProfileField::tableName(), [
            'profile_field_category_id' => 1,
            'field_type_class' => Text::class,
            'internal_name' => 'title',
            'title' => 'Title',
            'visible' => 1,
        ])->execute();
        Yii::$app->settings->set('displayNameSubFormat', 'title');

        $I->amAdmin();
        $I->amOnRoute('/user/mentioning', ['keyword' => 'Tester']);
        $I->seeResponseCodeIs(200);

        $items = array_column(json_decode($I->grabPageSource(), true), null, 'guid');

        $sara = $items[User::findOne(['id' => 3])->guid];
        Assert::assertSame('Test Master', $sara['description']);
        // No online status: the list unwraps the image's link, and with it the class placing the dot
        Assert::assertStringNotContainsString('user-online-status', $sara['image']);
        // Without a title (Peter Tester), no second line
        Assert::assertNull($items[User::findOne(['id' => 2])->guid]['description']);
    }

    public function testSpaceSaysItIsOnlyLinked(FunctionalTester $I): void
    {
        $I->wantTo('see that a Space mention notifies nobody, as the description of its suggestion');

        $I->amAdmin();
        $I->amOnRoute('/user/mentioning', ['keyword' => 'Space']);
        $I->seeResponseCodeIs(200);

        $spaces = array_filter(json_decode($I->grabPageSource(), true), static fn(array $item): bool => $item['type'] === 's');
        Assert::assertNotEmpty($spaces);
        foreach ($spaces as $space) {
            Assert::assertSame('Space · no notification', $space['description']);
        }
    }
}
