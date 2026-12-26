<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\comment;

use humhub\modules\comment\models\Comment;
use humhub\modules\content\widgets\richtext\converter\RichTextToHtmlConverter;
use humhub\modules\file\actions\DownloadAction;
use humhub\modules\file\models\File;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use humhub\widgets\mails\MailContentEntry;
use tests\codeception\_support\HumHubDbTestCase;

class MailContentEntryTest extends HumHubDbTestCase
{
    public function testOriginatorOfContentIsContentCreator(): void
    {
        $post = $this->createPost('User2');

        $html = MailContentEntry::widget(['content' => $post]);

        $this->assertStringContainsString('Sara Tester', $html);
    }

    public function testOriginatorOfCommentIsCommentAuthor(): void
    {
        $post = $this->createPost('User2');

        $this->becomeUser('User1');
        $comment = new Comment(['message' => 'Test comment', 'content_id' => $post->content->id]);
        $this->assertTrue($comment->save());

        $html = MailContentEntry::widget(['content' => $comment]);

        $this->assertStringContainsString('Peter Tester', $html);
        $this->assertStringNotContainsString('Sara Tester', $html);
    }

    public function testExplicitOriginatorIsKept(): void
    {
        $post = $this->createPost('User2');

        $html = MailContentEntry::widget([
            'content' => $post,
            'originator' => User::findOne(['id' => 4]),
        ]);

        $this->assertStringContainsString('Andreas Tester', $html);
        $this->assertStringNotContainsString('Sara Tester', $html);
    }

    public function testDownloadTokenOfPostIsIssuedToEachReceiver(): void
    {
        $file = $this->createFile();

        $post = $this->createPost('User2', $this->embedFile($file));

        $this->assertDownloadTokenIsIssuedToEachReceiver($post, $file);
    }

    public function testDownloadTokenOfCommentIsIssuedToEachReceiver(): void
    {
        $file = $this->createFile();

        $post = $this->createPost('User2');
        $comment = new Comment(['message' => $this->embedFile($file), 'content_id' => $post->content->id]);
        $this->assertTrue($comment->save());

        $this->assertDownloadTokenIsIssuedToEachReceiver($comment, $file);
    }

    public function testCacheKeyOfCommentKeepsPrefix(): void
    {
        $post = $this->createPost('User2');
        $comment = new Comment(['message' => 'Test comment', 'content_id' => $post->content->id]);
        $this->assertTrue($comment->save());

        $this->assertNotEquals(
            RichTextToHtmlConverter::buildCacheKeyForContent($comment),
            RichTextToHtmlConverter::buildCacheKeyForContent($comment, 'mail_entry'),
        );
    }

    private function assertDownloadTokenIsIssuedToEachReceiver($content, File $file): void
    {
        RichTextToHtmlConverter::flushCache();

        foreach ([User::findOne(['id' => 2]), User::findOne(['id' => 3])] as $receiver) {
            $html = MailContentEntry::widget(['content' => $content, 'receiver' => $receiver]);

            $this->assertStringContainsString('token=' . DownloadAction::generateDownloadToken($file, $receiver), $html);
        }
    }

    private function createFile(): File
    {
        $file = new File(['file_name' => 'test_image.jpg']);
        $this->assertTrue($file->save());

        return $file;
    }

    private function embedFile(File $file): string
    {
        return '![' . $file->file_name . '](file-guid:' . $file->guid . ')';
    }

    private function createPost(string $userName, string $message = 'Test post'): Post
    {
        $this->becomeUser($userName);

        $post = new Post(['message' => $message]);
        $post->silentContentCreation = true;
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $this->assertTrue($post->save());

        return $post;
    }
}
