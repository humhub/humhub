<?php

namespace humhub\modules\comment\activities;

use humhub\modules\activity\components\BaseContentActivity;
use humhub\modules\activity\interfaces\ConfigurableActivityInterface;
use humhub\modules\activity\models\Activity;
use humhub\modules\comment\models\Comment;
use humhub\modules\content\interfaces\ContentProvider;
use humhub\modules\content\widgets\richtext\converter\RichTextToPlainTextConverter;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\notification\components\MessageParam;
use Yii;
use yii\base\InvalidValueException;

final class NewCommentActivity extends BaseContentActivity implements ConfigurableActivityInterface
{
    private readonly Comment $comment;

    /**
     * @inerhitdoc
     */
    public int $webContentLength = 100;

    public function __construct(Activity $record, $config = [])
    {
        parent::__construct($record, $config);

        if (!$this->contentAddon instanceof ContentProvider) {
            throw new InvalidValueException('No content addon has been set. Activity: ' . $record->id);
        }

        if (!$this->contentAddon instanceof Comment) {
            throw new InvalidValueException('Content addon is not a valid comment object.');
        }

        $this->comment = $this->contentAddon;
    }

    public static function getTitle(): string
    {
        return Yii::t('CommentModule.base', 'Comments');
    }

    public static function getDescription(): string
    {
        return Yii::t('CommentModule.base', 'Whenever a new comment was written.');
    }

    protected function getMessage(array $params): string
    {
        return Yii::t('CommentModule.base', '{displayName} wrote a new comment {comment}.', $params);
    }

    /**
     * @inheritdoc
     */
    protected function getRedactedMessage(array $params): ?string
    {
        return Yii::t('CommentModule.base', '{displayName} commented on a {contentType}.', $params);
    }

    /**
     * Guests don't see the comment while the comment module hides comments from them.
     *
     * @inheritdoc
     */
    protected function isRedactedInWeb(): bool
    {
        return Yii::$app->user->isGuest && Yii::$app->getModule('comment')->guestHideComments;
    }

    /**
     * @inheritdoc
     */
    protected function getMessageParams(): array
    {
        $length = $this->getPreviewLength();

        return [
            'comment' => MessageParam::html(
                '"' . RichText::preview($this->comment->message, $length) . '"',
                "\n" . '"' . RichTextToPlainTextConverter::process($this->comment->message, [
                    RichTextToPlainTextConverter::OPTION_MAX_LENGTH => $length,
                ]) . '"',
            ),
        ];
    }
}
