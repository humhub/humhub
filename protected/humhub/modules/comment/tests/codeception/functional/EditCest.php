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

class EditCest
{
    public function testEditKeepsTheCommentedRecord(FunctionalTester $I)
    {
        $I->wantTo('ensure that editing a comment does not move it to another record');
        $I->amUser1();

        // Post 11 is a private Post in Space 2, User1 is a member there
        $comment = $this->createComment(Post::class, 11, 'A comment');
        $reply = $this->createComment(Comment::class, $comment->id, 'A reply');

        // The edit form names the commented record, here the reply of the comment itself
        $I->sendAjaxPostRequest(
            Url::to(['/comment/comment/edit', 'id' => $comment->id, 'objectModel' => Comment::class, 'objectId' => $reply->id]),
            ['Comment' => ['message' => 'The edited comment']],
        );
        $I->seeResponseCodeIs(200);

        $comment = Comment::findOne(['id' => $comment->id]);
        Assert::assertSame('The edited comment', $comment->message);
        Assert::assertSame(Post::class, $comment->object_model);
        Assert::assertEquals(11, $comment->object_id);
    }

    /**
     * Stores a comment of User1 directly
     */
    private function createComment(string $objectModel, int $objectId, string $message): Comment
    {
        Yii::$app->db->createCommand()->insert(Comment::tableName(), [
            'message' => $message,
            'object_model' => $objectModel,
            'object_id' => $objectId,
            'created_by' => 2,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_by' => 2,
            'updated_at' => date('Y-m-d H:i:s'),
        ])->execute();

        return Comment::findOne(['id' => Yii::$app->db->getLastInsertID()]);
    }
}
