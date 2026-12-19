<?php

namespace humhub\modules\like\activities;

use humhub\modules\activity\components\BaseContentActivity;
use humhub\modules\activity\interfaces\ConfigurableActivityInterface;
use humhub\modules\activity\models\Activity;
use humhub\modules\comment\models\Comment;
use humhub\modules\content\components\ContentAddonActiveRecord;
use humhub\modules\content\interfaces\ContentProvider;
use humhub\modules\like\models\Like;
use humhub\modules\notification\components\Grouping;
use humhub\modules\notification\components\MessageParam;
use Yii;
use yii\base\InvalidValueException;

class LikeActivity extends BaseContentActivity implements ConfigurableActivityInterface
{
    private readonly Like $like;

    public function __construct(Activity $record, $config = [])
    {
        parent::__construct($record, $config);

        if (!$this->contentAddon instanceof ContentProvider) {
            throw new InvalidValueException('No content addon has been set.' . $this->record->id);
        }

        if (!$this->contentAddon instanceof Like) {
            throw new InvalidValueException('Content addon is not a valid like object.');
        }

        $this->like = $this->contentAddon;
    }

    public static function getTitle(): string
    {
        return Yii::t('LikeModule.activities', 'Likes');
    }

    public static function getDescription(): string
    {
        return Yii::t('LikeModule.activities', 'Whenever someone likes something (e.g. a post or comment).');
    }

    protected function getMessage(array $params): string
    {
        if ($this->groupCount > 1) {
            return Yii::t('LikeModule.base', '{displayNames} like {content}.', $params);
        }
        return Yii::t('LikeModule.base', '{displayName} likes {content}.', $params);
    }

    /**
     * @inheritdoc
     */
    protected function getRedactedMessage(array $params): ?string
    {
        // `contentType` is the type of the content, also when a comment of it was liked
        return $this->like->getContentOwnerObject() instanceof ContentAddonActiveRecord
            ? Yii::t('LikeModule.base', '{groupCount, plural, =1{{displayName} likes} other{{displayNames} like}} a comment.', $params)
            : Yii::t('LikeModule.base', '{groupCount, plural, =1{{displayName} likes} other{{displayNames} like}} a {contentType}.', $params);
    }

    /**
     * Guests don't see a liked comment while the comment module hides comments from them.
     *
     * @inheritdoc
     */
    protected function isRedactedInWeb(): bool
    {
        return $this->like->getContentOwnerObject() instanceof Comment
            && Yii::$app->user->isGuest
            && Yii::$app->getModule('comment')->guestHideComments;
    }

    /**
     * `content` is the liked content or comment.
     *
     * @inheritdoc
     */
    protected function getMessageParams(): array
    {
        return [
            'content' => MessageParam::content($this->like->getContentOwnerObject()),
        ];
    }

    /**
     * The likes of one content, or of one comment (or other content addon) of it.
     *
     * @inheritdoc
     */
    public static function grouping(): ?Grouping
    {
        return Grouping::byContent()->andSourceParent();
    }
}
