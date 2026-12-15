<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\comment\components;

use humhub\modules\comment\models\Comment;
use humhub\modules\comment\services\CommentListService;
use humhub\modules\comment\widgets\CommentLink;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

/**
 * The popup mode's link opens the comments client-side (`comment.showComments`), by the
 * content's id alone - there is no server route rendering the popup.
 */
class CommentLinkTest extends HumHubDbTestCase
{
    public function testPopupLinkOpensTheSectionByContentId(): void
    {
        $this->becomeUser('User2');
        $content = Post::findOne(['id' => 11])->content;

        $html = CommentLink::widget(['content' => $content, 'mode' => CommentLink::MODE_POPUP]);

        $this->assertStringContainsString('data-action-click="comment.showComments"', $html);
        $this->assertStringContainsString('data-content-id="' . $content->id . '"', $html);
        $this->assertStringContainsString('data-modal-title="Comments"', $html);
        $this->assertStringNotContainsString('data-action-url', $html);
        // The same text as the other variants, the script does not update it
        $count = (new CommentListService($content, null))->getCount();
        $this->assertStringContainsString('>' . CommentLink::getLabel($count) . '</a>', $html);
        $this->assertStringNotContainsString('comment-label', $html);
    }

    /**
     * Without comments the popup link shows the label without the counter, like the other variants, not "(0)".
     */
    public function testPopupLinkWithoutCommentsHasNoCounter(): void
    {
        $this->becomeUser('User2');
        $post = new Post(['message' => 'No comments yet']);
        $post->content->setContainer(Space::findOne(['id' => 2]));
        $this->assertTrue($post->save());

        $html = CommentLink::widget(['content' => $post->content, 'mode' => CommentLink::MODE_POPUP]);

        $this->assertStringContainsString('>Comment</a>', $html);
        $this->assertStringNotContainsString('(0)', $html);
    }

    public function testCommentGivenAsObjectStandsForItsContent(): void
    {
        $this->becomeUser('User2');
        $content = Post::findOne(['id' => 11])->content;
        $comment = new Comment(['message' => 'Root', 'content_id' => $content->id]);
        $this->assertTrue($comment->save());

        $html = CommentLink::widget(['object' => $comment]);

        $this->assertStringContainsString('#comment_C' . $content->id . 'P', $html);
        $this->assertStringContainsString('Comment', $html);
        $this->assertStringNotContainsString('Reply', $html);
    }

    /**
     * The counter is part of the one translated text `Comment ({count})`; the link carries the text with the
     * placeholder and the one without the counter, the script only picks one.
     */
    public function testLinkCarriesTheLabelWithAndWithoutTheCounter(): void
    {
        $this->becomeUser('User2');
        $content = Post::findOne(['id' => 11])->content;
        $comment = new Comment(['message' => 'Root', 'content_id' => $content->id]);
        $this->assertTrue($comment->save());

        $html = CommentLink::widget(['content' => $content]);

        $this->assertMatchesRegularExpression(
            '~<span class="comment-label" data-label="Comment \(\{count\}\)" data-label-zero="Comment" data-count="\d+">Comment \(\d+\)</span>~',
            $html,
        );
    }

    public function testLabelOfTheCounter(): void
    {
        $this->assertSame('Comment', CommentLink::getLabel(0));
        $this->assertSame('Comment (1)', CommentLink::getLabel(1));
        $this->assertSame('Comment (12)', CommentLink::getLabel(12));
        $this->assertSame('Comment ({count})', CommentLink::getLabelTemplate());
        $this->assertSame('Comment', CommentLink::getLabelWithoutCount());
    }

    /**
     * Every language places the counter as it needs, the label without comments is the text without it.
     */
    public function testLabelOfTheCounterInAnotherLanguage(): void
    {
        $language = Yii::$app->language;
        Yii::$app->language = 'de';

        try {
            $this->assertSame('Kommentieren (3)', CommentLink::getLabel(3));
            $this->assertSame('Kommentieren ({count})', CommentLink::getLabelTemplate());
            $this->assertSame('Kommentieren', CommentLink::getLabel(0));
        } finally {
            Yii::$app->language = $language;
        }
    }

    /**
     * The content type is the noun of the key `Comment`; the link label is another key.
     */
    public function testContentNameIsTheNoun(): void
    {
        $this->assertSame('Comment', (new Comment())->getContentName());

        $language = Yii::$app->language;
        Yii::$app->language = 'de';

        try {
            $this->assertSame('Kommentar', (new Comment())->getContentName());
        } finally {
            Yii::$app->language = $language;
        }
    }
}
