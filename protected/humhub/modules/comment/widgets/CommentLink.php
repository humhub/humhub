<?php

namespace humhub\modules\comment\widgets;

use humhub\components\Widget;
use humhub\modules\comment\helpers\IdHelper;
use humhub\modules\comment\models\Comment as CommentModel;
use humhub\modules\comment\Module;
use humhub\modules\comment\services\CommentListService;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\models\Content;
use Yii;

class CommentLink extends Widget
{
    public const MODE_INLINE = 'inline';
    public const MODE_POPUP = 'popup';

    public Content $content;

    /**
     * @deprecated since 1.20, set {@see self::$content} instead. Kept for backward
     * compatibility - some modules still call `CommentLink::widget(['object' => $x])` (the
     * API before #7917 replaced polymorphic `object` relations with `content_id`). A comment
     * given here stands for its content: replies are linked by the comment island itself.
     * @var ContentActiveRecord|CommentModel|null
     */
    public $object = null;

    /**
     * Mode
     *
     * inline: Show comments on the same page with CommentsWidget (default)
     * popup: Open comments popup, display only link
     *
     * @var string
     */
    public $mode;

    public function init()
    {
        parent::init();

        if ($this->object !== null && !isset($this->content)) {
            $this->content = $this->object->content;
        }
    }

    /**
     * The label of the link with the counter in the translated text, e.g. "Comment (3)": the one string
     * `Comment ({count})` is translated, so every language places the counter as it needs.
     *
     * @param int $count the number of comments
     * @return string plain text
     * @since 1.20
     */
    public static function getLabel(int $count): string
    {
        if ($count < 1) {
            return static::getLabelWithoutCount();
        }

        return str_replace('{count}', (string) $count, static::getLabelTemplate());
    }

    /**
     * The label with the `{count}` placeholder, for the script that updates the link when the number changes.
     *
     * @since 1.20
     */
    public static function getLabelTemplate(): string
    {
        return Yii::t('CommentModule.base', 'Comment ({count})', ['count' => '{count}']);
    }

    /**
     * The label without comments: the translated text without the counter. Translators place the counter in
     * brackets, the Chinese ones use full-width brackets.
     *
     * @since 1.20
     */
    public static function getLabelWithoutCount(): string
    {
        return trim(preg_replace('/\s*[(（]\s*0\s*[)）]/u', '', Yii::t('CommentModule.base', 'Comment ({count})', ['count' => 0])));
    }

    public function run()
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('comment');

        // A guest who may not see comments still gets the link, to the login
        if (!(Yii::$app->user->isGuest && $module->guestHideComments) && !$module->canComment($this->content)) {
            return '';
        }

        if (empty($this->mode)) {
            $this->mode = self::MODE_INLINE;
        }

        return $this->render('link', [
            'id' => IdHelper::getId($this->content, null),
            'mode' => $this->mode,
            'content' => $this->content,
            'commentCount' => (new CommentListService($this->content, null))->getCount(),
            'module' => $module,
        ]);
    }
}
