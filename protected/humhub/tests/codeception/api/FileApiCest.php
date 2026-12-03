<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\api;

use ApiTester;
use humhub\modules\comment\models\Comment;
use humhub\modules\file\libs\FileQuota;
use humhub\modules\file\models\File;
use humhub\modules\file\tests\codeception\models\HistoryPost;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use Yii;

/**
 * The file API (`humhub\modules\file\controllers\api\FileController`) — the endpoint the Vue
 * `UploadField` posts to.
 *
 * Uploading is a batch operation, so the response reports per-file outcomes instead of
 * failing as a whole; these tests pin that contract (see the controller's own docblock and
 * `docs/develop/concept-api.md`).
 *
 * See `CommentApiCest` for why each test uses a single identity.
 */
class FileApiCest
{
    private function withCsrf(ApiTester $I): void
    {
        $rawToken = Yii::$app->security->generateRandomString();
        $I->setCookie('_csrf', $rawToken);
        $I->haveHttpHeader('X-CSRF-Token', Yii::$app->security->maskToken($rawToken));
    }

    /**
     * Writes a file into the runtime directory and returns its path — the stand-in for the
     * browser's multipart part.
     */
    private function tempFile(string $name, string $content): string
    {
        $path = Yii::getAlias('@runtime/api-upload-test');
        \yii\helpers\FileHelper::createDirectory($path);
        $file = $path . DIRECTORY_SEPARATOR . $name;
        file_put_contents($file, $content);

        return $file;
    }

    /**
     * An unattached file row owned by `$userId`, without going through an upload — for the
     * ownership case that would otherwise need a second session in the same test.
     */
    private function seedFile(int $userId): int
    {
        $file = new File();
        $file->file_name = 'seeded.txt';
        $file->mime_type = 'text/plain';
        $file->size = 6;
        $file->created_by = $userId;
        $file->updated_by = $userId;
        $file->save(false);

        return $file->id;
    }

    /**
     * A file of `$userId` attached to a new post (of `$postClass`) on their own profile.
     *
     * @param class-string<Post> $postClass
     */
    private function seedAttachedFile(int $userId, string $postClass): int
    {
        $post = new $postClass(['message' => 'API test content']);
        $post->content->container = User::findOne(['id' => $userId]);
        Assert::assertTrue($post->save(), implode(' ', $post->getFirstErrors()));

        $file = File::findOne(['id' => $this->seedFile($userId)]);
        $file->updateAttributes(['object_model' => $post::class, 'object_id' => $post->id]);

        return $file->id;
    }

    public function testUploadSingleFile(ApiTester $I)
    {
        $I->wantTo('upload one file and get its serialized shape back');
        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $I->sendPost('file', [], ['files' => [$this->tempFile('single.txt', 'hello upload')]]);

        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'errors' => [],
            'results' => [
                [
                    'fileName' => 'single.txt',
                    'mimeType' => 'text/plain',
                    'size' => 12,
                    'previewUrl' => null,
                    'displayUrl' => null,
                    'width' => null,
                    'height' => null,
                ],
            ],
        ]);

        $guid = $I->grabDataFromResponseByJsonPath('$.results[0].guid')[0];
        $id = (int)$I->grabDataFromResponseByJsonPath('$.results[0].id')[0];
        Assert::assertNotEmpty($guid);

        $file = File::findOne(['id' => $id]);
        Assert::assertNotNull($file, 'the upload was stored');
        Assert::assertEquals(1, $file->created_by);
        // Not attached to anything: the client submits the guid list with its own form.
        Assert::assertEmpty($file->object_model);
    }

    public function testUploadMultipleFiles(ApiTester $I)
    {
        $I->wantTo('upload several files in one request');
        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $I->sendPost('file', [], ['files' => [
            $this->tempFile('first.txt', 'one'),
            $this->tempFile('second.txt', 'two'),
        ]]);

        $I->seeResponseCodeIs(200);
        $names = $I->grabDataFromResponseByJsonPath('$.results[*].fileName');
        Assert::assertSame(['first.txt', 'second.txt'], $names);
        Assert::assertSame([], $I->grabDataFromResponseByJsonPath('$.errors')[0]);
    }

    public function testUploadReportsPerFileErrorsAndKeepsTheValidOnes(ApiTester $I)
    {
        $I->wantTo('see a rejected file reported per file while the valid one is stored');
        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $fileModule = Yii::$app->getModule('file');
        $previousMaxSize = $fileModule->settings->get('maxFileSize');
        $fileModule->settings->set('maxFileSize', 10);

        try {
            $I->sendPost('file', [], ['files' => [
                $this->tempFile('small.txt', 'ok'),
                $this->tempFile('big.txt', str_repeat('x', 200)),
            ]]);

            $I->seeResponseCodeIs(200);
            Assert::assertSame(['small.txt'], $I->grabDataFromResponseByJsonPath('$.results[*].fileName'));
            Assert::assertSame(['big.txt'], $I->grabDataFromResponseByJsonPath('$.errors[*].fileName'));
            Assert::assertNotEmpty($I->grabDataFromResponseByJsonPath('$.errors[0].messages')[0]);
        } finally {
            $fileModule->settings->set('maxFileSize', $previousMaxSize);
        }
    }

    public function testUploadRefusesAFileAboveTheQuota(ApiTester $I)
    {
        $I->wantTo('see a file refused that does not fit into the file quota of my group');
        // User1, in the default group "Users"
        $I->amLoggedInAs(2);
        $this->withCsrf($I);

        Group::updateAll(['file_quota' => 1], ['id' => 2]);
        File::updateAll(['total_size' => FileQuota::MB - 10], ['id' => $this->seedFile(2)]);

        try {
            $I->sendPost('file', [], ['files' => [
                $this->tempFile('fits.txt', str_repeat('x', 10)),
                $this->tempFile('too-big.txt', str_repeat('x', 11)),
            ]]);

            $I->seeResponseCodeIs(200);
            Assert::assertSame(['fits.txt'], $I->grabDataFromResponseByJsonPath('$.results[*].fileName'));
            Assert::assertSame(['too-big.txt'], $I->grabDataFromResponseByJsonPath('$.errors[*].fileName'));
            Assert::assertStringStartsWith(
                'Not enough storage space for this file.',
                $I->grabDataFromResponseByJsonPath('$.errors[0].messages[0]')[0],
            );
        } finally {
            Group::updateAll(['file_quota' => 0], ['id' => 2]);
        }
    }

    public function testUploadWithoutAnyFileIsARequestError(ApiTester $I)
    {
        $I->wantTo('get a validation error when the request carries no file at all');
        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $I->sendPost('file');

        $I->seeResponseCodeIs(422);
        $I->seeResponseJsonMatchesJsonPath('$.errors.files');
    }

    public function testDeleteOwnFile(ApiTester $I)
    {
        $I->wantTo('delete a file I uploaded myself');
        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $I->sendPost('file', [], ['files' => [$this->tempFile('deleteme.txt', 'bye')]]);
        $I->seeResponseCodeIs(200);
        $id = (int)$I->grabDataFromResponseByJsonPath('$.results[0].id')[0];

        $I->sendDelete("file/$id");
        $I->seeResponseCodeIs(204);
        Assert::assertNull(File::findOne(['id' => $id]), 'the file record is gone');

        $I->sendDelete("file/$id");
        $I->seeResponseCodeIs(404);
    }

    public function testCannotDeleteSomebodyElsesFile(ApiTester $I)
    {
        $I->wantTo('be refused when deleting a file uploaded by another user');
        // The other user's file is seeded in-process rather than uploaded through a second
        // session: an identity cannot be switched mid-test (see the class docblock).
        $id = $this->seedFile(2);

        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $I->sendDelete("file/$id");
        $I->seeResponseCodeIs(403);
        Assert::assertNotNull(File::findOne(['id' => $id]), 'the file survived the refused delete');
    }

    /**
     * The description of an image for people who cannot see it (its alternative text), set by its author
     */
    public function testDescribeOwnImage(ApiTester $I)
    {
        $I->wantTo('describe an image I uploaded, and clear the description again');
        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $I->sendPost('file', [], ['files' => [$this->tempFile('bicycle.png', 'png')]]);
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['results' => [['altText' => null]]]);
        $id = (int)$I->grabDataFromResponseByJsonPath('$.results[0].id')[0];

        $I->sendPatch("file/$id", ['altText' => '  A red bicycle by a lake  ']);
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['id' => $id, 'altText' => 'A red bicycle by a lake']);
        Assert::assertSame('A red bicycle by a lake', File::findOne(['id' => $id])->getAltText());

        $I->sendPatch("file/$id", ['altText' => '']);
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['altText' => null]);
        Assert::assertNull(File::findOne(['id' => $id])->getAltText());
    }

    /**
     * The description is given in the form, before the comment (or post) is sent: attaching the file keeps it
     */
    public function testADescriptionStaysWhenTheImageIsAttached(ApiTester $I)
    {
        $I->wantTo('describe an image, attach it to a comment and read the description from the comment');
        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $I->sendPost('file', [], ['files' => [$this->tempFile('lake.png', 'png')]]);
        $id = (int)$I->grabDataFromResponseByJsonPath('$.results[0].id')[0];
        $guid = $I->grabDataFromResponseByJsonPath('$.results[0].guid')[0];
        $I->sendPatch("file/$id", ['altText' => 'A calm lake']);
        $I->seeResponseCodeIs(200);

        $I->sendPost('comment', ['contentId' => 1, 'message' => 'With a photo', 'fileList' => [$guid]]);
        $I->seeResponseCodeIs(201);
        $commentId = (int)$I->grabDataFromResponseByJsonPath('$.id')[0];

        $I->sendGet("comment/$commentId");
        $I->seeResponseContainsJson(['files' => [['guid' => $guid, 'altText' => 'A calm lake']]]);
        $file = File::findOne(['id' => $id]);
        Assert::assertNotNull($file->object_id, 'the file is attached');
        Assert::assertSame('A calm lake', $file->getAltText());
    }

    public function testCannotDescribeSomebodyElsesFile(ApiTester $I)
    {
        $I->wantTo('be refused when describing a file uploaded by another user');
        $id = $this->seedFile(2);

        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $I->sendPatch("file/$id", ['altText' => 'Mine now']);
        $I->seeResponseCodeIs(403);
        Assert::assertNull(File::findOne(['id' => $id])->getAltText());

        $I->sendPatch('file/999999', ['altText' => 'Nothing']);
        $I->seeResponseCodeIs(404);
    }

    public function testRefusesATooLongDescription(ApiTester $I)
    {
        $I->wantTo('be told that a description is too long');
        $id = $this->seedFile(1);
        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $I->sendPatch("file/$id", ['altText' => str_repeat('a', File::ALT_TEXT_MAX_LENGTH + 1)]);
        $I->seeResponseCodeIs(422);
        $I->seeResponseJsonMatchesJsonPath('$.errors.altText');
        Assert::assertNull(File::findOne(['id' => $id])->getAltText());
    }

    /**
     * The metadata column holds the description JSON encoded, a non-ASCII character takes several of its characters
     */
    public function testKeepsANonAsciiDescriptionAndRefusesOneTheColumnCannotHold(ApiTester $I)
    {
        $I->wantTo('describe an image in other scripts, and be told when that does not fit');
        $id = $this->seedFile(1);
        $I->amLoggedInAs(1);
        $this->withCsrf($I);

        $text = 'Ein rotes Fahrrad am Ufer, dahinter Bäume 🚲';
        $I->sendPatch("file/$id", ['altText' => $text]);
        $I->seeResponseCodeIs(200);
        Assert::assertSame($text, File::findOne(['id' => $id])->getAltText());

        $umlauts = str_repeat('ä', File::ALT_TEXT_MAX_LENGTH);
        $I->sendPatch("file/$id", ['altText' => $umlauts]);
        $I->seeResponseCodeIs(200);
        Assert::assertSame($umlauts, File::findOne(['id' => $id])->getAltText());

        // Four bytes each: the longest text does not fit the column
        $I->sendPatch("file/$id", ['altText' => str_repeat('🚲', File::ALT_TEXT_MAX_LENGTH)]);
        $I->seeResponseCodeIs(422);
        $I->seeResponseJsonMatchesJsonPath('$.errors.altText');
        Assert::assertSame($umlauts, File::findOne(['id' => $id])->getAltText(), 'the description before stays');
    }

    public function testListsTheVersionsOfAFile(ApiTester $I)
    {
        $I->wantTo('read the versions of a file, newest first');
        $I->amLoggedInAs(1);
        $id = $this->seedAttachedFile(1, HistoryPost::class);
        Yii::$app->db->createCommand()->insert('file_history', [
            'file_id' => $id,
            'size' => 3,
            'hash_sha1' => str_repeat('a', 40),
            'created_at' => '2026-01-01 10:00:00',
            'created_by' => 2,
        ])->execute();
        $historyId = (int)Yii::$app->db->getLastInsertID();

        $I->sendGet("file/$id/versions");

        $I->seeResponseCodeIs(200);
        Assert::assertSame([2, 1], array_map('intval', $I->grabDataFromResponseByJsonPath('$.results[*].version')));
        Assert::assertSame([true, false], $I->grabDataFromResponseByJsonPath('$.results[*].current'));
        Assert::assertSame($historyId, (int)$I->grabDataFromResponseByJsonPath('$.results[1].id')[0]);
        Assert::assertStringContainsString('variant=old-' . $historyId, $I->grabDataFromResponseByJsonPath('$.results[1].downloadUrl')[0]);
        $I->seeResponseJsonMatchesJsonPath('$.results[1].createdBy.displayName');
    }

    public function testRefusesTheVersionsOfAFileTheCallerCannotSee(ApiTester $I)
    {
        $I->wantTo('not read the versions of somebody else\'s unattached file');
        $id = $this->seedFile(2);

        $I->amLoggedInAs(1);
        $I->sendGet("file/$id/versions");
        $I->seeResponseCodeIs(403);

        $I->sendGet('file/999999/versions');
        $I->seeResponseCodeIs(404);
    }

    public function testFindsNoVersionsOfAFileWithoutHistory(ApiTester $I)
    {
        $I->wantTo('find no versions of a file whose record keeps no history, so they do not name its uploader');
        $I->amLoggedInAs(1);

        $I->sendGet('file/' . $this->seedAttachedFile(1, Post::class) . '/versions');
        $I->seeResponseCodeIs(404);

        // An unattached file belongs to no record yet.
        $I->sendGet('file/' . $this->seedFile(1) . '/versions');
        $I->seeResponseCodeIs(404);
    }

    public function testGuestsCannotUploadOrDelete(ApiTester $I)
    {
        $I->wantTo('be rejected as a guest');

        $I->sendPost('file', [], ['files' => [$this->tempFile('guest.txt', 'nope')]]);
        $I->seeResponseCodeIs(401);

        $I->sendDelete('file/1');
        $I->seeResponseCodeIs(401);

        $I->sendPatch('file/1', ['altText' => 'Guest']);
        $I->seeResponseCodeIs(401);
    }

    public function testWrongVerbsDoNotReachTheController(ApiTester $I)
    {
        $I->wantTo('find no GET route on a single file');
        $I->amLoggedInAs(1);

        $I->sendGet('file/1');
        $I->seeResponseCodeIs(404);
    }

    /**
     * A comment of `$userId` on the content, created without the model (see `CommentApiCest::seedComment()`)
     */
    private function seedComment(int $contentId, int $userId): int
    {
        $now = date('Y-m-d H:i:s');
        Yii::$app->db->createCommand()->insert('comment', [
            'content_id' => $contentId,
            'message' => 'API test comment',
            'created_at' => $now,
            'created_by' => $userId,
            'updated_at' => $now,
            'updated_by' => $userId,
        ])->execute();

        return (int)Yii::$app->db->getLastInsertID();
    }

    /**
     * A file of `$userId` attached to a comment; `$showInStream` false as the rich text leaves a file it embeds
     */
    private function seedCommentFile(int $userId, int $commentId, string $fileName, bool $showInStream = true): File
    {
        $file = File::findOne(['id' => $this->seedFile($userId)]);
        $file->updateAttributes([
            'file_name' => $fileName,
            'show_in_stream' => $showInStream ? 1 : 0,
            'object_model' => Comment::class,
            'object_id' => $commentId,
            'content_id' => Comment::findOne(['id' => $commentId])->content_id,
        ]);

        return $file;
    }

    public function testListsTheFilesOfARecord(ApiTester $I)
    {
        $I->wantTo('list the attached files of a comment, as its edit form does');

        // Content 10: a public post in Space 2, of which User1 (user 2) is a member
        $commentId = $this->seedComment(10, 2);
        $attached = $this->seedCommentFile(2, $commentId, 'attached.txt');
        $second = $this->seedCommentFile(2, $commentId, 'second.txt');
        // Not listed: a file the text embeds, a file of another comment, an unattached file
        $this->seedCommentFile(2, $commentId, 'embedded.txt', false);
        $this->seedCommentFile(2, $this->seedComment(10, 2), 'other-comment.txt');
        $this->seedFile(2);

        $I->amLoggedInAs(2);

        $I->sendGet('file', ['objectModel' => Comment::class, 'objectId' => $commentId]);
        $I->seeResponseCodeIs(200);
        $guids = $I->grabDataFromResponseByJsonPath('$.results[*].guid');
        sort($guids);
        $expected = [$attached->guid, $second->guid];
        sort($expected);
        Assert::assertSame($expected, $guids);
        // The shape of a file as everywhere in the API
        $I->seeResponseContainsJson(['results' => [[
            'id' => $attached->id,
            'guid' => $attached->guid,
            'fileName' => 'attached.txt',
            'mimeType' => 'text/plain',
            'size' => 6,
            'altText' => null,
        ]]]);
        $I->seeResponseJsonMatchesJsonPath('$.results[0].downloadUrl');

        // A leading backslash names the same class
        $I->sendGet('file', ['objectModel' => '\\' . Comment::class, 'objectId' => $commentId]);
        $I->seeResponseCodeIs(200);
        Assert::assertCount(2, $I->grabDataFromResponseByJsonPath('$.results[*]'));

        // A record without files
        $I->sendGet('file', ['objectModel' => Comment::class, 'objectId' => $this->seedComment(10, 2)]);
        $I->seeResponseCodeIs(200);
        Assert::assertSame([], $I->grabDataFromResponseByJsonPath('$.results[*]'));

        // The files of a post are listed the same way
        $postFileId = $this->seedAttachedFile(2, Post::class);
        $I->sendGet('file', ['objectModel' => Post::class, 'objectId' => File::findOne(['id' => $postFileId])->object_id]);
        $I->seeResponseCodeIs(200);
        Assert::assertSame([$postFileId], $I->grabDataFromResponseByJsonPath('$.results[*].id'));
    }

    public function testRefusesTheFilesOfARecordTheCallerCannotSee(ApiTester $I)
    {
        $I->wantTo('not list the files of a record I may not see, or of something that is no record');

        // Content 1: Admin's private profile post, which User1 (user 2) cannot see
        $hiddenCommentId = $this->seedComment(1, 1);
        $this->seedCommentFile(1, $hiddenCommentId, 'hidden.txt');

        $I->amLoggedInAs(2);

        $I->sendGet('file', ['objectModel' => Comment::class, 'objectId' => $hiddenCommentId]);
        $I->seeResponseCodeIs(403);

        // A record whose files have no view rule: the list would hand out their guids
        $I->sendGet('file', ['objectModel' => User::class, 'objectId' => 1]);
        $I->seeResponseCodeIs(403);

        $I->sendGet('file', ['objectModel' => Comment::class, 'objectId' => 999999]);
        $I->seeResponseCodeIs(404);

        $noRecords = [
            'humhub\\modules\\comment\\models\\NoSuchRecord',
            'yii\\base\\Model',
            'not a class',
            '../../config/common',
            // Names of files the autoloader finds, which hold no class: a config, a view
            'humhub\\modules\\comment\\config',
            'humhub\\modules\\comment\\widgets\\views\\link',
        ];
        foreach ($noRecords as $objectModel) {
            $I->sendGet('file', ['objectModel' => $objectModel, 'objectId' => 1]);
            $I->seeResponseCodeIs(404);
            $I->dontSeeResponseContains('<');
        }

        $I->sendGet('file', ['objectId' => $hiddenCommentId]);
        $I->seeResponseCodeIs(422);
        $I->seeResponseJsonMatchesJsonPath('$.errors.objectModel');

        $I->sendGet('file', ['objectModel' => Comment::class]);
        $I->seeResponseCodeIs(422);
        $I->seeResponseJsonMatchesJsonPath('$.errors.objectId');

        // A list where one value belongs counts as missing
        $I->sendGet('file', ['objectModel' => [Comment::class], 'objectId' => $hiddenCommentId]);
        $I->seeResponseCodeIs(422);
        $I->seeResponseJsonMatchesJsonPath('$.errors.objectModel');

        $I->sendGet('file', ['objectModel' => Comment::class, 'objectId' => [$hiddenCommentId]]);
        $I->seeResponseCodeIs(422);
        $I->seeResponseJsonMatchesJsonPath('$.errors.objectId');
    }

    public function testGuestsCannotListTheFilesOfARecord(ApiTester $I)
    {
        $I->wantTo('be rejected as a guest, also for a public record');

        Yii::$app->getModule('user')->settings->set('auth.allowGuestAccess', 1);
        $commentId = $this->seedComment(10, 2);
        $this->seedCommentFile(2, $commentId, 'public.txt');

        $I->sendGet('file', ['objectModel' => Comment::class, 'objectId' => $commentId]);
        $I->seeResponseCodeIs(401);
    }
}
