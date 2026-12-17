<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\file;

use humhub\modules\comment\models\Comment;
use humhub\modules\file\actions\UploadAction;
use humhub\modules\file\controllers\FileController;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

/**
 * The record an upload is attached to right away (`objectModel`/`objectId`): a content or a comment the user may
 * edit, looked up without handing the class name of the request to the autoloader.
 */
class UploadActionTest extends HumHubDbTestCase
{
    private ?string $requestMethod = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->requestMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $_SERVER['REQUEST_METHOD'] = 'POST';
    }

    protected function tearDown(): void
    {
        $_SERVER['REQUEST_METHOD'] = $this->requestMethod;
        Yii::$app->request->setQueryParams([]);
        parent::tearDown();
    }

    /**
     * The record the action resolves for the given request parameters
     */
    private function uploadRecord(string $objectModel, $objectId)
    {
        Yii::$app->request->setQueryParams(['objectModel' => $objectModel, 'objectId' => $objectId]);
        $action = new UploadAction('upload', new FileController('file', Yii::$app->getModule('file')));
        $this->assertSame(['files' => []], $action->run());

        return $action->record;
    }

    public function testContentTheUserMayEdit()
    {
        $this->becomeUser('Admin');
        $record = $this->uploadRecord(Post::class, 1);

        $this->assertInstanceOf(Post::class, $record);
        $this->assertSame(1, $record->id);
    }

    public function testCommentTheUserMayEdit()
    {
        $this->becomeUser('Admin');
        $comment = new Comment(['message' => 'With files', 'content_id' => Post::findOne(['id' => 1])->content->id]);
        $this->assertTrue($comment->save());

        $record = $this->uploadRecord(Comment::class, $comment->id);
        $this->assertInstanceOf(Comment::class, $record);
        $this->assertSame($comment->id, $record->id);
    }

    public function testCommentOfAnotherUserUnderOwnContent()
    {
        // Post 3 was written by User1, the comment by User2
        $this->becomeUser('User2');
        $comment = new Comment(['message' => 'With files', 'content_id' => Post::findOne(['id' => 3])->content->id]);
        $this->assertTrue($comment->save());

        $this->becomeUser('User1');
        $this->assertNull($this->uploadRecord(Comment::class, $comment->id));
    }

    public function testContentTheUserMayNotEdit()
    {
        $this->becomeUser('User2');

        $this->assertNull($this->uploadRecord(Post::class, 1));
    }

    public function testRecordThatIsNoContentAttachesItsFilesItself()
    {
        $this->becomeUser('Admin');

        $this->assertNull($this->uploadRecord(User::class, 1));
        $this->assertNull($this->uploadRecord(Post::class, 999999));
        $this->assertNull($this->uploadRecord(Post::class, 'abc'));
    }

    public function testNameOfTheRequestDoesNotReachTheAutoloader()
    {
        $this->becomeUser('Admin');
        $probeClass = 'humhub\modules\file\tests\NoSuchUploadRecord';
        $requested = [];
        $probe = static function (string $class) use (&$requested): void {
            $requested[] = $class;
        };

        spl_autoload_register($probe, true, true);
        try {
            $this->assertNull($this->uploadRecord($probeClass, 1));
        } finally {
            spl_autoload_unregister($probe);
        }

        $this->assertNotContains($probeClass, $requested);
    }
}
