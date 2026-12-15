<?php

namespace humhub\modules\content\services;

use humhub\modules\comment\models\Comment;
use humhub\modules\content\models\Content;
use humhub\modules\file\converter\TextConverter;
use humhub\modules\file\libs\FileVariants;
use humhub\modules\file\libs\WebVtt;
use humhub\modules\file\models\File;
use humhub\modules\user\models\User;
use Yii;
use yii\caching\TagDependency;

class ContentSearchService
{
    public const CACHE_TAG = 'search-content';

    public function __construct(public Content $content)
    {
    }

    public function update(bool $asActiveJob = true): void
    {
        if (!$this->isIndexable()) {
            return;
        }

        if ((new ContentStateService(['content' => $this->content]))->isPublished()) {
            (new SearchDriverService())->update($this->content, $asActiveJob);
        } else {
            $this->delete($asActiveJob);
        }
    }

    public function delete(bool $asActiveJob = true): void
    {
        (new SearchDriverService())->delete($this->content->id, $asActiveJob);
    }

    /**
     * The text of the files of the content and of its comments: what a text converter extracts (e.g. of a PDF, see
     * {@see TextConverter}), the subtitles of video and audio files, the text recognized in images and scanned PDFs
     * ({@see FileVariants::RECOGNIZED_TEXT}) and the transcript of video and audio files
     * ({@see FileVariants::TRANSCRIPT})
     */
    public function getFileContentAsText(): string
    {
        $result = '';
        $textConverter = new TextConverter();

        foreach ($this->getFiles() as $file) {
            $texts = [];
            if ($textConverter->applyFile($file)) {
                $texts[] = $textConverter->getContentAsText();
            }

            $subtitles = self::getSubtitlesAsText($file);
            if ($subtitles !== '') {
                $texts[] = $subtitles;
            }

            foreach ([FileVariants::RECOGNIZED_TEXT, FileVariants::TRANSCRIPT] as $variant) {
                if ($file->store->has($variant)) {
                    $texts[] = (string)$file->store->getContent($variant);
                }
            }

            if ($texts !== []) {
                $result .= $file->file_name . ': ' . implode("\n\n", $texts) . "\n\n\n\n";
            }
        }

        return $result;
    }

    /**
     * The files of the content and of its comments
     *
     * @return File[]
     */
    private function getFiles(): array
    {
        $files = File::findAll(['object_model' => $this->content->object_model, 'object_id' => $this->content->object_id]);

        $commentIds = Comment::find()->select('id')->where(['content_id' => $this->content->id])->column();
        if ($commentIds !== []) {
            array_push($files, ...File::findAll(['object_model' => Comment::class, 'object_id' => $commentIds]));
        }

        return $files;
    }

    /**
     * The text of the subtitles and captions of a video or audio file, all languages
     *
     * @since 1.20
     */
    public static function getSubtitlesAsText(File $file): string
    {
        $mimeType = (string)$file->mime_type;
        if (!str_starts_with($mimeType, 'video/') && !str_starts_with($mimeType, 'audio/')) {
            return '';
        }

        $pattern = FileVariants::getTypes()['subtitles']['pattern'];
        $texts = [];

        foreach ((new FileVariants($file))->getAll() as $variant) {
            if (preg_match($pattern, $variant['name'])) {
                $texts[] = WebVtt::toText((string)$file->store->getContent($variant['name']));
            }
        }

        return implode("\n\n", array_filter($texts));
    }

    public function getCommentsAsText(): string
    {
        // ToDo: Add related files
        // ToDo: Add comments in correct order (add parents below

        $result = '';
        foreach (Comment::findAll(['content_id' => $this->content->id]) as $comment) {
            $result .= "\n\n" . $comment->message . "\n\n";
        }
        return $result;
    }

    public function isIndexable(): bool
    {
        if (empty($this->content->id)) {
            return false;
        }

        if ($this->content->stream_channel !== Content::STREAM_CHANNEL_DEFAULT) {
            return false;
        }

        if (!Yii::$app->getModule('content')->showDeactivatedUserContent) {
            $author = $this->content->createdBy;
            return $author && $author->status === User::STATUS_ENABLED;
        }

        return true;
    }

    public static function flushCache(): void
    {
        TagDependency::invalidate(Yii::$app->cache, self::CACHE_TAG);
    }
}
