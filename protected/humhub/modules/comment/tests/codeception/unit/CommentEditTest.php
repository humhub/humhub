<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace tests\codeception\unit\modules\content;

use humhub\modules\comment\models\Comment;
use humhub\modules\file\models\File;
use tests\codeception\_support\HumHubDbTestCase;

class CommentEditTest extends HumHubDbTestCase
{
    public function testNewCommentIsNotEdited(): void
    {
        $this->becomeUser('User2');
        $comment = new Comment([
            'message' => 'User2 comment!',
            'content_id' => 11,
        ]);

        $this->assertTrue($comment->save());
        $this->assertFalse($comment->isUpdated());

        // Reload content
        $comment = Comment::findOne(['id' => $comment->id]);
        $this->assertFalse($comment->content->isUpdated());
    }

    public function testEditedContentIsEdited(): void
    {
        $this->becomeUser('User2');
        $comment = new Comment([
            'message' => 'User2 comment!',
            'content_id' => 11,
        ]);

        $this->assertTrue($comment->save());

        // Wait a second in order to prevent created_at = edited_at
        sleep(1);

        // Reload content
        $comment = Comment::findOne(['id' => $comment->id]);
        $comment->message = 'Updated Message';
        $this->assertTrue($comment->save());

        // See https://github.com/humhub/humhub/issues/4381
        $comment->refresh();
        $this->assertTrue($comment->isUpdated());

        // Reload content
        $comment = Comment::findOne(['id' => $comment->id]);
        $this->assertTrue($comment->isUpdated());
    }

    public function testEditDeletesHiddenFileRemovedFromMessage(): void
    {
        $this->becomeUser('User2');

        $file = $this->createFile(['show_in_stream' => 0]);
        $comment = $this->createComment('Text ![](file-guid:' . $file->guid . ')');
        $this->assertTrue($this->isAttached($comment, $file));

        $this->edit($comment, 'Text without the image');

        $this->assertNull(File::findOne(['guid' => $file->guid]));
    }

    public function testEditKeepsHiddenFileStillInMessage(): void
    {
        $this->becomeUser('User2');

        $file = $this->createFile(['show_in_stream' => 0]);
        $comment = $this->createComment('Text ![](file-guid:' . $file->guid . ')');

        $this->edit($comment, 'Changed text ![](file-guid:' . $file->guid . ')');

        $this->assertTrue($this->isAttached($comment, $file));
    }

    public function testEditKeepsHiddenFileWithBracketsInTheText(): void
    {
        $this->becomeUser('User2');

        $file = $this->createFile(['show_in_stream' => 0]);
        $comment = $this->createComment('Text ![Plan](file-guid:' . $file->guid . ')');

        $this->edit($comment, 'Text ![Plan \\[new\\]](file-guid:' . $file->guid . ')');
        $this->assertInstanceOf(File::class, File::findOne(['guid' => $file->guid]));

        $this->edit($comment, 'Text');
        $this->assertNull(File::findOne(['guid' => $file->guid]));
    }

    public function testEditKeepsAttachedFilesNeverInMessage(): void
    {
        $this->becomeUser('User2');

        $visible = $this->createFile(['show_in_stream' => 1]);
        $hidden = $this->createFile(['show_in_stream' => 0]);
        $comment = $this->createComment('Text', [$visible->guid, $hidden->guid]);
        $this->assertTrue($this->isAttached($comment, $visible));
        $this->assertTrue($this->isAttached($comment, $hidden));

        $this->edit($comment, 'Changed text');

        $this->assertTrue($this->isAttached($comment, $visible));
        $this->assertTrue($this->isAttached($comment, $hidden));
    }

    private function edit(Comment $comment, string $message): void
    {
        $comment = Comment::findOne(['id' => $comment->id]);
        $comment->message = $message;
        $this->assertTrue($comment->save());
    }

    private function isAttached(Comment $comment, File $file): bool
    {
        return File::findOne(['guid' => $file->guid])?->isAssignedTo($comment) ?? false;
    }

    private function createComment(string $message, array $fileList = []): Comment
    {
        $comment = new Comment(['message' => $message, 'content_id' => 11, 'fileList' => $fileList]);
        $this->assertTrue($comment->save());

        return Comment::findOne(['id' => $comment->id]);
    }

    /**
     * @param array<string, int> $attributes
     */
    private function createFile(array $attributes = []): File
    {
        $file = new File();
        $file->file_name = 'test.png';
        $this->assertTrue($file->save());
        $file->updateAttributes(array_merge(['created_by' => 3], $attributes));

        return $file;
    }
}
