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
use PHPUnit\Framework\Assert;
use user\FunctionalTester;

class MentioningCest
{
    public function testContentFollowersOfReadableContent(FunctionalTester $I)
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

    public function testContentFollowersOfUnreadableContent(FunctionalTester $I)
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
