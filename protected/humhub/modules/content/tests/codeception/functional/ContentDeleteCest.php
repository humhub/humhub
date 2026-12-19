<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace content\functional;

use content\FunctionalTester;
use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use PHPUnit\Framework\Assert;
use yii\helpers\Url;

/**
 * `content/content/delete` addresses the content by its id.
 */
class ContentDeleteCest
{
    public function testDeleteByContentId(FunctionalTester $I): void
    {
        $I->wantTo('delete a content by its id');

        $I->amAdmin();
        $contentId = Post::findOne(['created_by' => 1])->content->id;
        $I->sendAjaxPostRequest(Url::to(['/content/content/delete']), ['id' => $contentId]);

        $I->seeResponseCodeIs(200);
        Assert::assertTrue(json_decode($I->grabPageSource(), true)['success']);
        Assert::assertNull(Content::findOne(['id' => $contentId, 'state' => Content::STATE_PUBLISHED]));
    }

    public function testFormerModelParameterIsRefused(FunctionalTester $I): void
    {
        $I->wantTo('ensure a request with the former model parameter deletes nothing');

        $I->amAdmin();
        $post = Post::findOne(['created_by' => 1]);
        $I->sendAjaxPostRequest(
            Url::to(['/content/content/delete', 'model' => Post::class, 'id' => $post->id]),
            ['id' => $post->content->id],
        );

        $I->seeResponseCodeIs(400);
        Assert::assertNotNull(Content::findOne(['id' => $post->content->id, 'state' => Content::STATE_PUBLISHED]));
    }
}
