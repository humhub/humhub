<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace like\functional;

use humhub\modules\comment\models\Comment;
use humhub\modules\like\models\Like;
use humhub\modules\post\models\Post;
use like\FunctionalTester;
use PHPUnit\Framework\Assert;
use Yii;
use yii\helpers\Url;

/**
 * The like controller resolves the liked record of `contentModel`/`contentId` without handing the class name of the
 * request to the autoloader, and only after the access rules of the controller.
 */
class LikeTargetCest
{
    /**
     * A class name no file declares: whether the controller asks the autoloader for it
     */
    private const PROBE_CLASS = 'humhub\modules\like\tests\NoSuchLikeTarget';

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

    public function testGuestRequestDoesNotLoadTheRequestedClass(FunctionalTester $I)
    {
        $I->wantTo('ensure a guest request does not hand the class name to the autoloader');

        $I->amOnPage(Url::to(['/like/like/like', 'contentModel' => self::PROBE_CLASS, 'contentId' => 1]));

        Assert::assertNotContains(self::PROBE_CLASS, $this->requested);
        $I->seeCurrentUrlMatches('~user(/|%2F)auth(/|%2F)login~');
    }

    public function testUserRequestDoesNotLoadTheRequestedClass(FunctionalTester $I)
    {
        $I->wantTo('ensure a request of a user does not hand the class name to the autoloader');

        $I->amUser1();
        $I->sendAjaxGetRequest(Url::to(['/like/like/user-list', 'contentModel' => self::PROBE_CLASS, 'contentId' => 1]));

        Assert::assertNotContains(self::PROBE_CLASS, $this->requested);
        $I->seeResponseCodeIs(404);
    }

    public function testLikeAPost(FunctionalTester $I)
    {
        $I->wantTo('like a post');

        $I->amAdmin();
        $post = Post::findOne(['id' => 1]);
        $I->sendAjaxPostRequest(Url::to(['/like/like/like', 'contentModel' => Post::class, 'contentId' => $post->id]));

        $I->seeResponseCodeIs(200);
        Assert::assertTrue(Like::find()->where(['object_model' => Post::class, 'object_id' => $post->id, 'created_by' => 1])->exists());
    }

    public function testLikeAComment(FunctionalTester $I)
    {
        $I->wantTo('like a comment');

        $I->amAdmin();
        $comment = $this->createComment(Post::class, 1, 'A comment to like');
        $I->sendAjaxPostRequest(Url::to(['/like/like/like', 'contentModel' => Comment::class, 'contentId' => $comment->id]));

        $I->seeResponseCodeIs(200);
        Assert::assertTrue(Like::find()->where(['object_model' => Comment::class, 'object_id' => $comment->id, 'created_by' => 1])->exists());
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
