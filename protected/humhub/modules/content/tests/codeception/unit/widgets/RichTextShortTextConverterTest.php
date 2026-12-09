<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\modules\content\widgets\richtext\converter\RichTextToHtmlConverter;
use humhub\modules\content\widgets\richtext\converter\RichTextToShortHtmlConverter;
use humhub\modules\content\widgets\richtext\converter\RichTextToShortTextConverter;
use humhub\modules\content\widgets\richtext\extensions\mentioning\MentioningExtension;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\file\models\File;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Throwable;
use yii\base\InvalidConfigException;

class RichTextShortTextConverterTest extends HumHubDbTestCase
{
    /*
     * Links
     */

    /**
     * @throws InvalidConfigException
     */
    public function testConvertLinkToShortText(): void
    {
        $this->assertConversionResult(
            'Test [Link](https://www.humhub.com/de)',
            "Test Link",
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertTextWithMaxLength(): void
    {
        $this->assertConversionResult(
            'Test **text** truncation',
            "Test...",
            ['maxLength' => 5],
        );
    }

    public function testConvertMultiByteTextWithMaxLength(): void
    {
        $this->assertConversionResult(
            '相*ウ*ヨ報<br />夫チエ**景東署**シイ連苦ワ径特サニコワ政深ちぎ見敗ぜあじも内庫ゅしづぽ児意泉ねッを黒能わぱふ緩昇ろじ帯北悩びぞば。',
            "相ウヨ報 夫チエ景東...",
            [RichTextToShortTextConverter::OPTION_MAX_LENGTH => 10],
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertMultiParagraphWithMaxLength(): void
    {
        $this->assertConversionResult(
            "Test **bold text** truncation\n\nNew Paragraph",
            "Test bold text truncation New...",
            ['maxLength' => 30],
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertLinkWithSpecialCharToShortText(): void
    {
        $this->assertConversionResult(
            'Test [Link &< Link](https://www.humhub.com/de)',
            "Test Link &amp;&lt; Link",
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertRelativeLinkToShortText(): void
    {
        $this->assertConversionResult(
            'Test [Link](/p/site)',
            "Test Link",
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertRelativeLinkWithSpecialCharToShortText(): void
    {
        $this->assertConversionResult(
            'Test [Link &< Link](/p/site)',
            "Test Link &amp;&lt; Link",
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testEmptyLinkLabelToShortText(): void
    {
        $this->assertConversionResult(
            'Test [](/p/site)',
            "Test",
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testInvalidProtocolLinkToShortText(): void
    {
        $this->assertConversionResult(
            'Test [Invalid Url](javascript:alert(1))',
            "Test Invalid Url",
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testLinkWithMarkedText(): void
    {
        $this->assertConversionResult(
            'Test [**Bold** Url](http://localhost/p/site)',
            "Test Bold Url",
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertLinkifiedLink(): void
    {
        $this->assertConversionResult(
            'Test http://localhost/p/site',
            "Test http://localhost/p/site",
        );
    }

    public function testConvertMailtoLink(): void
    {
        $this->assertConversionResult(
            'Test [Test Mail](mailto:test@test.com)',
            'Test Test Mail',
        );
    }

    /*
     * Images
     */

    /**
     * @throws InvalidConfigException
     */
    public function testConvertImageToShortText(): void
    {
        $this->assertConversionResult(
            'Test ![Alt Text](https://www.humhub.com/static/img/logo.png)',
            'Test [Image]',
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertImageWithSpecialCharToShortText(): void
    {
        $this->assertConversionResult(
            'Test ![Alt & < Text](https://www.humhub.com/static/img/logo.png)',
            'Test [Image]',
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertRelativeImageToShortText(): void
    {
        $this->assertConversionResult(
            'Test ![Alt Text](/static/img/logo.png)',
            'Test [Image]',
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertRelativeImageWithSpecialCharToShortText(): void
    {
        $this->assertConversionResult(
            'Test ![Alt & < Text](/static/img/logo.png)',
            'Test [Image]',
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertImageWithTitleText(): void
    {
        $this->assertConversionResult(
            'Test ![Image Label](http://localhost/static/img/logo.png "Image Title")',
            'Test [Image]',
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertImageWithSizeToShortText(): void
    {
        $this->assertConversionResult(
            'Test ![Scaled Image](http://localhost/static/img/logo.png "img6.jpg" =150x)',
            'Test [Image]',
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertImageWithSizeAndNoTitleToShortText(): void
    {
        $this->assertConversionResult(
            'Test ![Scaled Image](http://localhost/static/img/logo.png =150x)',
            'Test [Image]',
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertImageWithImageAlignmentRight(): void
    {
        $this->assertConversionResult(
            'Test ![Scaled Image>](http://localhost/static/img/logo.png =150x)',
            'Test [Image]',
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertImageWithImageAlignmentLeft(): void
    {
        $this->assertConversionResult(
            'Test ![Scaled Image<](http://localhost/static/img/logo.png =150x)',
            'Test [Image]',
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertImageWithImageAlignmentCenter(): void
    {
        $this->assertConversionResult(
            'Test ![Scaled Image><](http://localhost/static/img/logo.png =150x)',
            'Test [Image]',
        );
    }

    /*
     * Videos
     */

    public function testConvertVideoToShortText(): void
    {
        $this->assertConversionResult(
            'Test ![Video Title](https://www.humhub.com/static/sample.mp4 video)',
            'Test [Video]',
        );
    }

    public function testConvertVideoWithAllOptionsToShortText(): void
    {
        $this->assertConversionResult(
            'Test ![Video Title><](https://www.humhub.com/static/sample.mp4 video controls autoplay muted loop =300x200)',
            'Test [Video]',
        );
    }

    /*
     * Audios
     */

    public function testConvertAudioToShortText(): void
    {
        $this->assertConversionResult(
            'Test ![Audio Title](https://www.humhub.com/static/sample.mp3 audio)',
            'Test [Audio]',
        );
    }

    public function testConvertAudioWithAllOptionsToShortText(): void
    {
        $this->assertConversionResult(
            'Test ![Audio Title><](https://www.humhub.com/static/sample.mp3 audio controls autoplay muted loop)',
            'Test [Audio]',
        );
    }

    /*
     * Paragraph
     */

    public function testParagraph(): void
    {
        $this->assertConversionResult(
            "Paragraph1\n\nParagraph2",
            "Paragraph1 Paragraph2",
        );
    }

    /*
     * Emoji
     */

    public function testConvertEmojiToUtf8Text(): void
    {
        $this->assertConversionResult(
            "Test emoji :smile:",
            "Test emoji 😄",
        );
    }

    /*
     * Mentioning
     */
    public function testMentioningToShortText(): void
    {
        $user = User::findOne(['id' => 1]);

        $this->assertConversionResult(
            'Test mention ' . MentioningExtension::buildMentioning($user),
            "Test mention @" . $user->getDisplayName(),
        );
    }

    public function testMentionNotFound(): void
    {
        $this->assertConversionResult(
            'Test non existing mention [Non Existing](mention:xyz "...")',
            "Test non existing mention @Non Existing",
        );
    }

    public function testMentionInActiveUser(): void
    {
        $user = User::findOne(['id' => 2]);
        $user->updateAttributes(['status' => User::STATUS_DEACTIVATED]);

        $this->assertConversionResult(
            'Test mention ' . MentioningExtension::buildMentioning($user),
            "Test mention @" . $user->getDisplayName() . "",
        );
    }

    public function testMentionEmptyText(): void
    {
        $user = User::findOne(['id' => 1]);

        $this->assertConversionResult(
            'Test mention [](mention:' . $user->guid . ')',
            "Test mention @" . $user->getDisplayName(),
        );
    }

    /*
    * file-guid extension
    */
    public function testFileGuidText(): void
    {
        $file = new File([
            'guid' => 'xyz',
            'object_model' => Post::class,
            'object_id' => 1,
            'file_name' => 'text.txt',
            'hash_sha1' => 'xxx',
            'title' => 'Test File',
            'mime_type' => 'text/plain',
            'size' => 302176,
        ]);

        try {
            $file->save();
        } catch (Throwable) {
            // Need to catch since hash saving will fail
        }

        $this->assertConversionResult(
            'Test file [Test File](file-guid:xyz)',
            "Test file Test File",
        );
    }

    public function testFileNotFound(): void
    {
        $this->assertConversionResult(
            'Test file [Test File](file-guid:doesNotExist)',
            "Test file Test File",
        );
    }

    public function testImageFile(): void
    {
        $file = new File([
            'guid' => 'xyz',
            'object_model' => Post::class,
            'object_id' => 1,
            'file_name' => 'text.jpg',
            'hash_sha1' => 'xxx',
            'title' => 'Test Image',
            'mime_type' => 'image/jpeg',
            'size' => 302176,
        ]);

        try {
            $file->save();
        } catch (Throwable) {
            // Need to catch since hash saving will fail
        }

        $this->assertConversionResult(
            'Test file ![Test File](file-guid:xyz)',
            'Test file [Image]',
        );
    }

    public function testImageFileWithRightAlign(): void
    {
        $file = new File([
            'guid' => 'xyz',
            'object_model' => Post::class,
            'object_id' => 1,
            'file_name' => 'text.jpg',
            'hash_sha1' => 'xxx',
            'title' => 'Test Image',
            'mime_type' => 'image/jpeg',
            'size' => 302176,
        ]);

        try {
            $file->save();
        } catch (Throwable) {
            // Need to catch since hash saving will fail
        }

        $this->assertConversionResult(
            'Test file ![Test File>](file-guid:xyz)',
            'Test file [Image]',
        );
    }

    public function testImageFileWithLeftAlign(): void
    {
        $file = new File([
            'guid' => 'xyz',
            'object_model' => Post::class,
            'object_id' => 1,
            'file_name' => 'text.jpg',
            'hash_sha1' => 'xxx',
            'title' => 'Test Image',
            'mime_type' => 'image/jpeg',
            'size' => 302176,
        ]);

        try {
            $file->save();
        } catch (Throwable) {
            // Need to catch since hash saving will fail
        }

        $this->assertConversionResult(
            'Test file ![Test File<](file-guid:xyz)',
            'Test file [Image]',
        );
    }

    public function testImageFileWithCenterAlign(): void
    {
        $file = new File([
            'guid' => 'xyz',
            'object_model' => Post::class,
            'object_id' => 1,
            'file_name' => 'text.jpg',
            'hash_sha1' => 'xxx',
            'title' => 'Test Image',
            'mime_type' => 'image/jpeg',
            'size' => 302176,
        ]);

        try {
            $file->save();
        } catch (Throwable) {
            // Need to catch since hash saving will fail
        }
        $this->assertConversionResult(
            'Test file ![Test File><](file-guid:xyz)',
            'Test file [Image]',
        );
    }

    public function testImageFileNotFound(): void
    {
        $this->assertConversionResult(
            'Test file ![Test File><](file-guid:doesNotExist)',
            'Test file [Image]',
        );
    }

    public function testDataImage(): void
    {
        // DATA images currently not supported
        $this->assertConversionResult(
            '![](data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAUAAAAFCAYAAACNbyblAAAAHElEQVQI12P4//8/w38GIAXDIBKE0DHxgljNBAAO9TXL0Y4OHwAAAABJRU5ErkJggg==)',
            '[Image]',
        );
    }


    /*
     * oembed extension
     */
    public function testConvertOembed(): void
    {
        $this->assertConversionResult(
            '[https://www.youtube.com/watch?v=xxxy](oembed:https://www.youtube.com/watch?v=xxxy)',
            'https://www.youtube.com/watch?v=xxxy',
        );
    }

    /*
     * marks
     */
    public function testConvertMarkBold1(): void
    {
        $this->assertConversionResult(
            'This is **bold**',
            "This is bold",
        );
    }

    public function testConvertMarkBold2(): void
    {
        $this->assertConversionResult(
            'This is __bold__',
            "This is bold",
        );
    }

    public function testConvertMarkItalic1(): void
    {
        $this->assertConversionResult(
            'This is _italic_',
            "This is italic",
        );
    }

    public function testConvertMarkItalic2(): void
    {
        $this->assertConversionResult(
            'This is *italic*',
            "This is italic",
        );
    }

    public function testConvertMarkInlineCode(): void
    {
        $this->assertConversionResult(
            'This is `inline code`',
            "This is inline code",
        );
    }

    public function testConvertMarkStrike(): void
    {
        $this->assertConversionResult(
            'This is ~~strikethrough text~~',
            "This is strikethrough text",
        );
    }

    /*
     * Lists
     */
    public function testConvertOrderedList(): void
    {
        $this->assertConversionResult(
            "This is a list\n\n1. First Element\n2. Second Element",
            "This is a list 1. First Element 2. Second Element",
        );
    }

    public function testConvertOrderedListWithCustomNumbers(): void
    {
        $this->assertConversionResult(
            "This is a list\n\n21. November - First line\n22. November - Second line\n23. November - Third line",
            'This is a list 21. November - First line 22. November - Second line 23. November - Third line',
        );

        $this->assertConversionResult(
            "This is a list\n\n29. November - First line\n24. November - Second line\n15. November - Third line",
            'This is a list 29. November - First line 24. November - Second line 15. November - Third line',
        );
    }

    public function testConvertOrderedSubList(): void
    {
        $this->assertConversionResult(
            "This is a list\n\n1 First Element\n   1 First Sub Element\n2 Second Element",
            "This is a list 1 First Element 1 First Sub Element 2 Second Element",
        );
    }

    public function testConvertOrderedMultipleSubItems(): void
    {
        $this->assertConversionResult(
            "This is a list\n\n1 First Element\n   1 First Sub Element\n   2 Second Sub Element\n2 Second Element",
            "This is a list 1 First Element 1 First Sub Element 2 Second Sub Element 2 Second Element",
        );
    }

    public function testConvertUnorderedList(): void
    {
        $this->assertConversionResult(
            "This is a list\n\n- First Element\n- Second Element",
            "This is a list - First Element - Second Element",
        );
    }

    public function testConvertUnorderedSubList(): void
    {
        $this->assertConversionResult(
            "This is a list\n\n- First Element\n   - First Sub Element\n- Second Element",
            "This is a list - First Element - First Sub Element - Second Element",
        );
    }

    public function testConvertUnorderedMultipleSubItems(): void
    {
        $this->assertConversionResult(
            "This is a list\n\n- First Element\n   - First Sub Element\n   - Second Sub Element\n- Second Element",
            "This is a list - First Element - First Sub Element - Second Sub Element - Second Element",
        );
    }

    public function testConvertUnorderedMultipleLevelSubItems(): void
    {
        $this->assertConversionResult(
            "This is a list\n\n- First Element\n   - First Sub Element\n      - Second **Level Sub** Element\n- Second Element",
            "This is a list - First Element - First Sub Element - Second Level Sub Element - Second Element",
        );
    }

    /*
    * Tables
    */
    public function testConvertTable(): void
    {
        $this->assertConversionResult(
            "| Tables        | Are           | Cool  |\n| ------------- |:-------------:| -----:|\n| col 3 is      | right-aligned | $1600 |",
            "[Table]",
        );
    }

    public function testConvertTableWithInlineMark(): void
    {
        $this->assertConversionResult(
            "| Tables        | Are           | Cool  |\n| ------------- |:-------------:| -----:|\n| col 3 is      | **right**-aligned | $1600 |",
            "[Table]",
        );
    }

    /*
     * encoding
     */

    public function testConvertSpecialCharacters(): void
    {
        $this->assertConversionResult(
            "Test special chars like & or <test>>",
            "Test special chars like &amp; or &lt;test&gt;&gt;",
        );
    }

    /*
     * Quote
     */

    public function testConvertBlockQuote(): void
    {
        $this->assertConversionResult(
            "> This is a quote",
            "This is a quote",
        );
    }

    public function testConvertBlockNestedQuote(): void
    {
        $this->assertConversionResult(
            "> This is a quote \n>\n> > within a quote",
            "This is a quote within a quote",
        );
    }

    /*
     * Code block
     */
    public function testConvertBlockCodeBlock(): void
    {
        $this->assertConversionResult(
            "```\n<b>This is a code block</b>\n```",
            "[Code Block]",
        );
    }

    public function testConvertBlockCodeBlockWithLanguage(): void
    {
        $this->assertConversionResult(
            "```html\n<b>This is a code block</b>\n```",
            "[Code Block]",
        );
    }

    /*
    * Headline
    */

    public function testConvertBlockHeadline(): void
    {
        $this->assertConversionResult(
            "# First order headline",
            "First order headline",
        );
    }

    public function testConvertBlockHeadlineSecondLevel(): void
    {
        $this->assertConversionResult(
            "## First order headline",
            "First order headline",
        );
    }

    /*
    * Html
    */
    public function testConvertHtmlBlock(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "<div>This is html</div>",
            "&lt;div&gt;This is html&lt;/div&gt;",
        );
    }

    public function testConvertInlineHtml(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "This is <em>bold text</em>",
            "This is &lt;em&gt;bold text&lt;/em&gt;",
        );
    }

    /*
     * Hard Break
     */

    public function testHardBreak(): void
    {
        $this->assertConversionResult(
            "Test\\\nBreak",
            "Test Break",
        );
    }

    public function testHardBreakWithPreserveOption(): void
    {
        $this->assertConversionResult(
            "Test\\\nBreak",
            "Test\nBreak",
            [RichTextToShortTextConverter::OPTION_PRESERVE_SPACES => true],
        );
    }

    public function testHardBreakWithPreserveAndNL2BROption(): void
    {
        $this->assertConversionResult(
            "Test\\\nBreak",
            "Test<br>\nBreak",
            [
                RichTextToShortTextConverter::OPTION_PRESERVE_SPACES => true,
                RichTextToShortHtmlConverter::OPTION_NL2BR => true,
            ],
        );
    }

    public function testHardBreakWithoutNewLine(): void
    {
        $this->assertConversionResult(
            "Test\\\n",
            "Test",
        );
    }

    public function testHtmlBreak(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "This is <br> was a hard line break",
            "This is was a hard line break",
        );
    }

    public function testHtmlBreakWithPreserveOption(): void
    {
        $this->assertConversionResult(
            "This is <br> was a hard line break",
            "This is \n was a hard line break",
            [RichTextToShortTextConverter::OPTION_PRESERVE_SPACES => true],
        );
    }

    public function testMultipleHtmlBreak(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            'This is <br> was a hard <br /> line break',
            "This is was a hard line break",
        );
    }

    public function testConvertBreakInHtmlBlock(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "<div>This is <br> html</div>",
            "&lt;div&gt;This is html&lt;/div&gt;",
        );
    }

    /*
     * new line seperation of blocks
     */
    public function testParagraphs(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "Paragraph1\n\nParagraph2\n\nParagraph3 with\nnew line",
            "Paragraph1 Paragraph2 Paragraph3 with new line",
        );
    }

    public function testCodeBlockAfterParagraph(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "Paragraph1\n\n```\ncode block\n```",
            "Paragraph1 [Code Block]",
        );
    }

    public function testParagraphAfterCodeBlock(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "```\ncode block\n```\n\nParagraph1",
            "[Code Block] Paragraph1",
        );
    }

    /*
     * HR
     */

    public function testConvertHR(): void
    {
        $this->assertConversionResult(
            "---",
            "",
        );
    }


    public function testCache(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "```\ncode block\n```\n\nParagraph1",
            "[Code Block] Paragraph1",
            [RichTextToShortTextConverter::OPTION_CACHE_KEY => 'test1'],
        );

        $this->assertConversionResult(
            "IgnoreSinceCached...",
            "[Code Block] Paragraph1",
            [RichTextToShortTextConverter::OPTION_CACHE_KEY => 'test1'],
        );
    }

    public function testCacheWithDifferentMaxLength(): void
    {

        $this->assertConversionResult(
            "This **is a long** text we will truncate",
            "This is a...",
            [
                RichTextToShortTextConverter::OPTION_CACHE_KEY => 'test2',
                RichTextToShortTextConverter::OPTION_MAX_LENGTH => 9,
            ],
        );

        $this->assertConversionResult(
            "IgnoreSinceCached...",
            "This is a long text...",
            [
                RichTextToShortTextConverter::OPTION_CACHE_KEY => 'test2',
                RichTextToShortTextConverter::OPTION_MAX_LENGTH => 19,
            ],
        );
    }

    public function testMixedConverterCachedResult(): void
    {
        $this->assertConversionResult('TestXY', 'TestXY', [RichTextToHtmlConverter::OPTION_CACHE_KEY => 'myResult']);
        $test = RichText::convert('ShouldNotBeCached', RichText::FORMAT_PLAINTEXT, [RichTextToHtmlConverter::OPTION_CACHE_KEY => 'myResult']);
        static::assertEquals('ShouldNotBeCached', $test);
    }

    private function assertConversionResult(string $markdown, $expected = null, $options = []): void
    {
        if ($expected === null) {
            $expected = $markdown;
        }

        $result = RichText::convert($markdown, RichText::FORMAT_SHORTTEXT, $options);
        // Currently relative image
        static::assertEquals($expected, $result);
    }

}
