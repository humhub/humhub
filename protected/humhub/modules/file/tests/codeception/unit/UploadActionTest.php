<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\file;

use humhub\models\RecordMap;
use humhub\modules\comment\models\Comment;
use humhub\modules\file\actions\UploadAction;
use humhub\modules\file\controllers\FileController;
use humhub\modules\file\models\File;
use humhub\modules\file\models\FileUpload;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class UploadActionTest extends HumHubDbTestCase
{
    private ?string $requestMethod = null;

    protected function setUp(): void
    {
        parent::setUp();
        // Uploads are POST requests: the target record is only resolved for one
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
    private function uploadRecord(array $params)
    {
        Yii::$app->request->setQueryParams($params);
        $action = new UploadAction('upload', new FileController('file', Yii::$app->getModule('file')));
        $this->assertSame(['files' => []], $action->run());

        return $action->record;
    }

    public function testContentTheUserMayEdit(): void
    {
        $this->becomeUser('Admin');
        $post = Post::findOne(['id' => 1]);

        $record = $this->uploadRecord(['recordId' => RecordMap::getId($post)]);

        $this->assertInstanceOf(Post::class, $record);
        $this->assertSame($post->id, $record->id);
    }

    public function testCommentTheUserMayEdit(): void
    {
        $this->becomeUser('Admin');
        $comment = new Comment(['message' => 'With files', 'content_id' => Post::findOne(['id' => 1])->content->id]);
        $this->assertTrue($comment->save());

        $record = $this->uploadRecord(['recordId' => RecordMap::getId($comment)]);

        $this->assertInstanceOf(Comment::class, $record);
        $this->assertSame($comment->id, $record->id);
    }

    public function testCommentOfAnotherUserUnderOwnContent(): void
    {
        // Post 3 was written by User1, the comment by User2
        $this->becomeUser('User2');
        $comment = new Comment(['message' => 'With files', 'content_id' => Post::findOne(['id' => 3])->content->id]);
        $this->assertTrue($comment->save());

        $this->becomeUser('User1');
        $this->assertNull($this->uploadRecord(['recordId' => RecordMap::getId($comment)]));
    }

    public function testContentTheUserMayNotEdit(): void
    {
        $this->becomeUser('User2');

        $this->assertNull($this->uploadRecord(['recordId' => RecordMap::getId(Post::findOne(['id' => 1]))]));
    }

    public function testRecordThatIsNoContentAttachesItsFilesItself(): void
    {
        $this->becomeUser('Admin');

        $this->assertNull($this->uploadRecord(['recordId' => RecordMap::getId(User::findOne(['id' => 1]))]));
        $this->assertNull($this->uploadRecord(['recordId' => 999999999]));
        $this->assertNull($this->uploadRecord(['recordId' => 'abc']));
        $this->assertNull($this->uploadRecord(['recordId' => [1]]));
    }

    public function testClassNameAndIdAreNotAcceptedAnymore(): void
    {
        $this->becomeUser('Admin');

        $this->assertNull($this->uploadRecord(['objectModel' => Post::class, 'objectId' => 1]));
    }

    public function testErrorResponseNamesTheReasonsOfTheUploadedFile(): void
    {
        $file = new FileUpload(['file_name' => 'movie.mp4']);
        $file->addError('uploadedFile', 'Only files with these extensions are allowed: pdf.');
        $file->addError('file_name', 'Not reported beside the reason of the uploaded file.');

        $response = $this->errorResponse($file);

        $this->assertTrue($response['error']);
        $this->assertSame(['Only files with these extensions are allowed: pdf.'], $response['errors']);
        $this->assertSame('movie.mp4', $response['name']);
    }

    public function testErrorResponseNamesTheReasonsOfOtherAttributes(): void
    {
        $file = new FileUpload(['file_name' => str_repeat('a', 300) . '.mp4', 'mime_type' => 'video/mp4']);
        $this->assertFalse($file->validate(['file_name', 'mime_type']));
        $file->addError('size', 'The file is too big.');

        $response = $this->errorResponse($file);

        $this->assertSame([
            $file->getFirstError('file_name'),
            'The file is too big.',
        ], $response['errors']);
        $this->assertStringContainsString('255', $response['errors'][0]);
    }

    public function testErrorResponseWithoutAReasonSaysTheFileCouldNotBeUploaded(): void
    {
        $file = new FileUpload(['file_name' => 'a&b.pdf']);

        $response = $this->errorResponse($file);

        $this->assertSame('File a&amp;b.pdf could not be uploaded!', $response['errors']);
        $this->assertSame('a&amp;b.pdf', $response['name']);
    }

    private function errorResponse(File $file): array
    {
        $action = new class ('upload', new FileController('file', Yii::$app->getModule('file'))) extends UploadAction {
            public function errorResponse(File $file): array
            {
                return $this->getErrorResponse($file);
            }
        };

        return $action->errorResponse($file);
    }
}
