<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace user\functional;

use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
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

    public function testContentFollowersOfReadableContent(FunctionalTester $I): void
    {
        $I->wantTo('ensure the comment form suggests the followers of content I can view');

        $I->amAdmin();
        $post = $this->createPrivateSpacePost();
        $I->logout();

        // User1 is a member of Space 3
        $I->amUser1();
        $I->amOnRoute('/user/mentioning/content', ['id' => $post->content->id, 'keyword' => '']);
        $I->seeResponseCodeIs(200);
        Assert::assertContains('Admin Tester', array_column(json_decode($I->grabPageSource(), true), 'name'));
    }

    public function testContentFollowersOfUnreadableContent(FunctionalTester $I): void
    {
        $I->wantTo('ensure the followers of content I cannot view are not listed');

        $I->amAdmin();
        $post = $this->createPrivateSpacePost();
        $I->logout();

        // User3 is not a member of Space 3
        $I->amUser3();
        $I->amOnRoute('/user/mentioning/content', ['id' => $post->content->id, 'keyword' => '']);
        $I->seeResponseCodeIs(403);

        $I->amOnRoute('/user/mentioning/content', ['id' => $post->content->id, 'keyword' => 'Admin']);
        $I->seeResponseCodeIs(403);
    }

    private function createPrivateSpacePost(): Post
    {
        $post = new Post();
        $post->message = 'Private Space Post';
        $post->content->setContainer(Space::findOne(['id' => 3]));
        $post->content->visibility = Content::VISIBILITY_PRIVATE;
        Assert::assertTrue($post->save());

        return $post;
    }
}
