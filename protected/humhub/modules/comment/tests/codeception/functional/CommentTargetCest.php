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

/**
 * The comment controller resolves the commented record of `objectModel`/`objectId` without handing the class name
 * of the request to the autoloader.
 */
class CommentTargetCest
{
    /**
     * A class name no file declares: whether the controller asks the autoloader for it
     */
    private const PROBE_CLASS = 'humhub\modules\comment\tests\NoSuchCommentTarget';

    /**
     * @var string[] the class names the autoloader was asked for during the request
     */
    private array $requested = [];

    private ?\Closure $probe = null;

    public function _before()
    {
        $this->requested = [];
        $this->probe = function (string $class): void {
            $this->requested[] = $class;
        };
        spl_autoload_register($this->probe, true, true);
    }

    public function _after()
    {
        spl_autoload_unregister($this->probe);
    }

    public function testRequestDoesNotLoadTheRequestedClass(FunctionalTester $I)
    {
        $I->wantTo('ensure a request of a user does not hand the class name to the autoloader');

        $I->amUser1();
        $I->sendAjaxGetRequest(Url::to(['/comment/comment/show', 'objectModel' => self::PROBE_CLASS, 'objectId' => 1]));

        Assert::assertNotContains(self::PROBE_CLASS, $this->requested);
        $I->seeResponseCodeIs(404);
    }

    public function testShowTheCommentsOfAPost(FunctionalTester $I)
    {
        $I->wantTo('show the comments of a post');

        $I->amAdmin();
        $comment = $this->createComment(Post::class, 1, 'A comment to show');
        $I->sendAjaxGetRequest(Url::to(['/comment/comment/show', 'objectModel' => Post::class, 'objectId' => 1]));

        $I->seeResponseCodeIs(200);
        $I->see($comment->message);
    }

    public function testShowTheRepliesOfAComment(FunctionalTester $I)
    {
        $I->wantTo('show the replies of a comment');

        $I->amAdmin();
        $comment = $this->createComment(Post::class, 1, 'A comment to reply to');
        $this->createComment(Comment::class, $comment->id, 'A reply to the comment');

        $I->sendAjaxGetRequest(Url::to(['/comment/comment/show', 'objectModel' => Comment::class, 'objectId' => $comment->id]));

        $I->seeResponseCodeIs(200);
        $I->see('A reply to the comment');
    }

    /**
     * Stores a comment of the admin directly, as the fixtures have none
     */
    private function createComment(string $objectModel, int $objectId, string $message): Comment
    {
        Yii::$app->db->createCommand()->insert(Comment::tableName(), [
            'message' => $message,
            'object_model' => $objectModel,
            'object_id' => $objectId,
            'created_by' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_by' => 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ])->execute();

        return Comment::findOne(['id' => Yii::$app->db->getLastInsertID()]);
    }
}
