<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace comment\functional;

use comment\FunctionalTester;
use humhub\modules\comment\models\Comment;
use humhub\modules\post\models\Post;
use PHPUnit\Framework\Assert;
use Yii;
use yii\helpers\Url;

class ShowCest
{
    public function testPageSizeIsLimited(FunctionalTester $I)
    {
        $I->wantTo('ensure that loading more comments never returns more than one page');
        $I->amUser1();

        // Post 11 is a private Post in Space 2, User1 is a member there
        for ($i = 1; $i <= 15; $i++) {
            Assert::assertTrue((new Comment(['message' => 'Comment ' . $i, 'object_model' => Post::class, 'object_id' => 11]))->save());
        }

        $maxPageSize = Yii::$app->getModule('comment')->commentsBlockLoadSize;

        // pageSize => expected number of comments
        $cases = [5 => 5, 1000 => $maxPageSize, -3 => $maxPageSize, -1 => $maxPageSize, 0 => $maxPageSize];
        foreach ($cases as $pageSize => $expectedCount) {
            $I->sendAjaxGetRequest(Url::to(['/comment/comment/show', 'objectModel' => Post::class, 'objectId' => 11, 'pageSize' => $pageSize]));
            $I->seeResponseCodeIs(200);
            Assert::assertSame(
                $expectedCount,
                substr_count($I->grabPageSource(), 'data-action-component="comment.Comment"'),
                'pageSize ' . $pageSize,
            );
        }
    }
}
