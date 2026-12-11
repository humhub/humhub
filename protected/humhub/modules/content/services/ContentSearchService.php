<?php

namespace humhub\modules\content\services;

use humhub\modules\comment\models\Comment;
use humhub\modules\content\models\Content;
use humhub\modules\file\converter\TextConverter;
use humhub\modules\file\libs\FileVariants;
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
     * {@see TextConverter}) and the text of their variants, e.g. subtitles ({@see FileVariants::getTexts()})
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

            array_push($texts, ...array_values((new FileVariants($file))->getTexts()));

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
