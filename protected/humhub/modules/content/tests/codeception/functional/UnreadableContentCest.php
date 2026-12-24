<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace content\functional;

use content\FunctionalTester;
use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use PHPUnit\Framework\Assert;

class UnreadableContentCest
{
    public function testRedirectToContentContainerRequiresReadableContent(FunctionalTester $I): void
    {
        $I->wantTo('ensure the redirect to the container of a content does not reveal the container of an unreadable content');

        $I->amAdmin();
        $content = $this->createPrivateSpacePost();

        // User1 is a member of the private Space 5
        $I->amUser1(true);
        $I->stopFollowingRedirects();
        $I->amOnRoute('/content/content/redirect-to-content-container', ['contentId' => $content->id]);
        $I->seeResponseCodeIsRedirection();

        $I->startFollowingRedirects();
        $I->amUser2(true);
        $I->stopFollowingRedirects();
        $I->amOnRoute('/content/content/redirect-to-content-container', ['contentId' => $content->id]);
        $I->seeResponseCodeIs(404);
        $I->dontSeeInSource($content->container->guid);
    }

    public function testMoveContentRequiresReadableContent(FunctionalTester $I): void
    {
        $I->wantTo('ensure moving a content does not reveal the container of an unreadable content');

        $I->amAdmin();
        $content = $this->createPrivateSpacePost();

        // User1 is a member of the private Space 5, User2 not
        $I->amUser1(true);
        $I->amOnSpace(5, '/content/move/move', ['id' => $content->id]);
        $I->seeResponseCodeIs(200);
        $I->seeInSource($content->container->guid);

        $I->amUser2(true);
        $I->amOnSpace1('/content/move/move', ['id' => $content->id]);
        $I->seeResponseCodeIs(404);
        $I->dontSeeInSource($content->container->guid);

        $I->amOnSpace1('/content/move/move', ['id' => 0]);
        $I->seeResponseCodeIs(404);

        // JSON responses last, the test client keeps their response format
        $I->amOnSpace1('/content/move/search', ['contentId' => $content->id, 'keyword' => 'Space']);
        $I->seeResponseCodeIs(404);
    }

    private function createPrivateSpacePost(): Content
    {
        $post = new Post(Space::findOne(['id' => 5]), Content::VISIBILITY_PRIVATE, ['message' => 'Private Space Post']);
        Assert::assertTrue($post->save());

        return $post->content;
    }
}
