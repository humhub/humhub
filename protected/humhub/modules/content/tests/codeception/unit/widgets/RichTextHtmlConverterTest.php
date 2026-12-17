<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\libs\UUID;
use humhub\modules\content\widgets\richtext\AbstractRichText;
use humhub\modules\content\widgets\richtext\converter\BaseRichTextConverter;
use humhub\modules\content\widgets\richtext\extensions\mentioning\MentioningExtension;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\file\models\File;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Throwable;

class RichTextHtmlConverterTest extends HumHubDbTestCase
{
    /*
     * Links
     */

    public function testConvertLinkToHtml(): void
    {
        $this->assertConversionResult(
            'Test [Link](https://www.humhub.com/de)',
            '<p>Test <a href="https://www.humhub.com/de" target="_blank" rel="nofollow noreferrer noopener">Link</a></p>',
        );
    }

    public function testConvertLinkWithCustomTargetToHtml(): void
    {
        $this->assertConversionResult(
            'Test [Link](https://www.humhub.com/de)',
            '<p>Test <a href="https://www.humhub.com/de" target="_self" rel="nofollow noreferrer noopener">Link</a></p>',
            [BaseRichTextConverter::OPTION_LINK_TARGET => '_self'],
        );
    }

    public function testConvertLinkAsText(): void
    {
        $this->assertConversionResult(
            'Test [Link](https://www.humhub.com/de)',
            '<p>Test Link</p>',
            [BaseRichTextConverter::OPTION_LINK_AS_TEXT => '_self'],
        );
    }

    public function testConvertLinkWithoutTargetToHtml(): void
    {
        $this->assertConversionResult(
            'Test [Link](https://www.humhub.com/de)',
            '<p>Test <a href="https://www.humhub.com/de">Link</a></p>',
            [BaseRichTextConverter::OPTION_PREV_LINK_TARGET => true],
        );
    }


    public function testConvertLinkWithTitleToHtml(): void
    {
        $this->assertConversionResult(
            'Test [Link](https://www.humhub.com/de "Link Title")',
            '<p>Test <a href="https://www.humhub.com/de" target="_blank" title="Link Title" rel="nofollow noreferrer noopener">Link</a></p>',
        );
    }

    public function testConvertLinkWithSpecialCharToHtml(): void
    {
        $this->assertConversionResult(
            'Test [Link &< Link](https://www.humhub.com/de)',
            '<p>Test <a href="https://www.humhub.com/de" target="_blank" rel="nofollow noreferrer noopener">Link &amp;&lt; Link</a></p>',
        );
    }

    public function testConvertRelativeLinkToHtml(): void
    {
        $this->assertConversionResult(
            'Test [Link](/p/site)',
            '<p>Test <a href="http://localhost/p/site" target="_blank" rel="nofollow noreferrer noopener">Link</a></p>',
        );
    }

    public function testConvertRelativeLinkWithSpecialCharToHtml(): void
    {
        $this->assertConversionResult(
            'Test [Link &< Link](/p/site)',
            '<p>Test <a href="http://localhost/p/site" target="_blank" rel="nofollow noreferrer noopener">Link &amp;&lt; Link</a></p>',
        );
    }

    public function testEmptyLinkLabelToHtml(): void
    {
        $this->assertConversionResult(
            'Test [](/p/site)',
            '<p>Test <a href="http://localhost/p/site" target="_blank" rel="nofollow noreferrer noopener"></a></p>',
        );
    }

    public function testNestedBracketsInLinkLabel(): void
    {
        $this->assertConversionResult(
            'Test [a [b] c](http://localhost/p/site)',
            '<p>Test <a href="http://localhost/p/site" target="_blank" rel="nofollow noreferrer noopener">a [b] c</a></p>',
        );
    }

    public function testLinkAfterUnclosedBracket(): void
    {
        $this->assertConversionResult(
            'Test [a [b](http://localhost/p/site)',
            '<p>Test [a <a href="http://localhost/p/site" target="_blank" rel="nofollow noreferrer noopener">b</a></p>',
        );
    }

    public function testManyUnclosedBrackets(): void
    {
        foreach (['[a' => ']', '![' => '!]'] as $open => $close) {
            $start = microtime(true);
            $result = RichText::convert(str_repeat($open, 1500) . $close, RichText::FORMAT_HTML);
            $duration = microtime(true) - $start;

            // Takes milliseconds when each bracket is looked at a few times only, seconds otherwise
            static::assertLessThan(0.5, $duration, $open);
            static::assertStringStartsWith('<p>' . str_repeat($open, 100), $result);
        }
    }

    public function testLinkWithMarkedText(): void
    {
        $this->assertConversionResult(
            'Test [**Bold** Link](http://localhost/p/site)',
            '<p>Test <a href="http://localhost/p/site" target="_blank" rel="nofollow noreferrer noopener"><strong>Bold</strong> Link</a></p>',
        );
    }

    public function testConvertLinkifiedLink(): void
    {
        $this->assertConversionResult(
            'Test http://localhost/p/site',
            "<p>Test http://localhost/p/site</p>",
        );
    }

    public function testConvertMailtoLink(): void
    {
        $this->assertConversionResult(
            'Test [Test Mail](mailto:test@test.com)',
            '<p>Test <a href="mailto:test@test.com" target="_blank" rel="noreferrer noopener">Test Mail</a></p>',
        );
    }

    /*
     * Images
     */

    public function testConvertImageToHtml(): void
    {
        $this->assertConversionResult(
            'Test ![Alt Text](https://www.humhub.com/static/img/logo.png)',
            '<p>Test <img src="https://www.humhub.com/static/img/logo.png" alt="Alt Text"></p>',
        );
    }

    public function testConvertImageAsLink(): void
    {
        $this->assertConversionResult(
            'Test ![Alt Text](https://www.humhub.com/static/img/logo.png)',
            '<p>Test <a href="https://www.humhub.com/static/img/logo.png" target="_blank" rel="nofollow noreferrer noopener">Alt Text</a></p>',
            [BaseRichTextConverter::OPTION_IMAGE_AS_LINK => true],
        );
    }

    public function testConvertImageWithoutTitleAsLink(): void
    {
        $this->assertConversionResult(
            'Test ![](https://www.humhub.com/static/img/logo.png)',
            '<p>Test <a href="https://www.humhub.com/static/img/logo.png" target="_blank" rel="nofollow noreferrer noopener">https://www.humhub.com/static/img/logo.png</a></p>',
            [BaseRichTextConverter::OPTION_IMAGE_AS_LINK => true],
        );
    }

    public function testConvertImageAsText(): void
    {
        $this->assertConversionResult(
            'Test ![Alt Text](https://www.humhub.com/static/img/logo.png)',
            '<p>Test Alt Text</p>',
            [BaseRichTextConverter::OPTION_IMAGE_AS_LINK => true, BaseRichTextConverter::OPTION_LINK_AS_TEXT => true],
        );
    }

    public function testConvertImageWithoutTitleAsText(): void
    {
        $this->assertConversionResult(
            'Test ![](https://www.humhub.com/static/img/logo.png)',
            '<p>Test https://www.humhub.com/static/img/logo.png</p>',
            [BaseRichTextConverter::OPTION_IMAGE_AS_LINK => true, BaseRichTextConverter::OPTION_LINK_AS_TEXT => true],
        );
    }

    public function testConvertImageWithSpecialCharToHtml(): void
    {
        $this->assertConversionResult(
            'Test ![Alt &< Text](https://www.humhub.com/static/img/logo.png)',
            '<p>Test <img src="https://www.humhub.com/static/img/logo.png" alt="Alt &amp;&lt; Text"></p>',
        );
    }

    public function testConvertRelativeImageToHtml(): void
    {
        $this->assertConversionResult(
            'Test ![Alt Text](/static/img/logo.png)',
            '<p>Test <img src="http://localhost/static/img/logo.png" alt="Alt Text"></p>',
        );
    }

    public function testConvertRelativeImageWithSpecialCharToHtml(): void
    {
        $this->assertConversionResult(
            'Test ![Alt & < Text](/static/img/logo.png)',
            '<p>Test <img src="http://localhost/static/img/logo.png" alt="Alt &amp; &lt; Text"></p>',
        );
    }

    public function testConvertImageWithTitleText(): void
    {
        $this->assertConversionResult(
            'Test ![Image Alt](http://localhost/static/img/logo.png "Image Title")',
            '<p>Test <img src="http://localhost/static/img/logo.png" alt="Image Alt" title="Image Title"></p>',
        );
    }

    public function testConvertImageWithSizeToHtml(): void
    {
        // Image size is currently not supported in html output
        $this->assertConversionResult(
            'Test ![Scaled Image](http://localhost/static/img/logo.png "img6.jpg" =150x)',
            '<p>Test <img src="http://localhost/static/img/logo.png" width="150" alt="Scaled Image" title="img6.jpg"></p>',
        );
    }

    public function testConvertImageWithSizeAndNoTitleToHtml(): void
    {
        // Image size is currently not supported in html output
        $this->assertConversionResult(
            'Test ![Scaled Image](http://localhost/static/img/logo.png =150x)',
            '<p>Test <img src="http://localhost/static/img/logo.png" width="150" alt="Scaled Image"></p>',
        );
    }

    public function testConvertImageWithImageAlignmentRight(): void
    {
        $this->assertConversionResult(
            'Test ![Scaled Image>](http://localhost/static/img/logo.png =150x)',
            '<p>Test <img class="float-end" src="http://localhost/static/img/logo.png" width="150" alt="Scaled Image"></p>',
        );
    }

    public function testConvertImageWithImageAlignmentLeft(): void
    {
        $this->assertConversionResult(
            'Test ![Scaled Image<](http://localhost/static/img/logo.png =150x)',
            '<p>Test <img class="float-start" src="http://localhost/static/img/logo.png" width="150" alt="Scaled Image"></p>',
        );
    }

    public function testConvertImageWithImageAlignmentCenter(): void
    {
        $this->assertConversionResult(
            'Test ![Scaled Image><](http://localhost/static/img/logo.png =150x)',
            '<p>Test <img class="d-block mx-auto" src="http://localhost/static/img/logo.png" width="150" alt="Scaled Image"></p>',
        );
    }

    /*
     * Videos
     */

    public function testConvertVideoToHtml(): void
    {
        $this->assertConversionResult(
            'Test ![Video title](https://www.humhub.com/static/sample.mp4 video)',
            '<p>Test <video src="https://www.humhub.com/static/sample.mp4" title="Video title"></video></p>',
        );
    }

    public function testConvertVideoAsLink(): void
    {
        $this->assertConversionResult(
            'Test ![Video title](https://www.humhub.com/static/sample.mp4 video)',
            '<p>Test <a href="https://www.humhub.com/static/sample.mp4" target="_blank" rel="nofollow noreferrer noopener">Video title</a></p>',
            [BaseRichTextConverter::OPTION_IMAGE_AS_LINK => true],
        );
    }

    public function testConvertVideoAsText(): void
    {
        $this->assertConversionResult(
            'Test ![Video title](https://www.humhub.com/static/sample.mp4 video)',
            '<p>Test Video title</p>',
            [BaseRichTextConverter::OPTION_IMAGE_AS_LINK => true, BaseRichTextConverter::OPTION_LINK_AS_TEXT => true],
        );
    }

    public function testConvertVideoWithAllOptions(): void
    {
        $this->assertConversionResult(
            'Test ![Video title><](http://localhost/static/sample.mp4 video controls autoplay muted loop =320x240)',
            '<p>Test <video class="d-block mx-auto" src="http://localhost/static/sample.mp4" width="320" height="240" title="Video title" controls autoplay muted loop></video></p>',
        );
    }

    public function testConvertVideoWithUnknownOptions()
    {
        // Only the known media options become attributes
        $this->assertConversionResult(
            'Test ![Video title](http://localhost/static/sample.mp4 video onloadstart data-action-click=client.get style=x controls)',
            '<p>Test <video src="http://localhost/static/sample.mp4" title="Video title" controls></video></p>',
        );

        $this->assertConversionResult(
            "Test ![Video title](http://localhost/static/sample.mp4 {video data-ui-show-more data-read-more-text='x' class='fixed-top' loop})",
            '<p>Test <video src="http://localhost/static/sample.mp4" title="Video title"></video></p>',
        );
    }

    /*
     * Audios
     */

    public function testConvertAudioToHtml(): void
    {
        $this->assertConversionResult(
            'Test ![Audio title](https://www.humhub.com/static/sample.mp3 audio)',
            '<p>Test <audio src="https://www.humhub.com/static/sample.mp3" title="Audio title"></audio></p>',
        );
    }

    public function testConvertAudioAsLink(): void
    {
        $this->assertConversionResult(
            'Test ![Audio title](https://www.humhub.com/static/sample.mp3 audio)',
            '<p>Test <a href="https://www.humhub.com/static/sample.mp3" target="_blank" rel="nofollow noreferrer noopener">Audio title</a></p>',
            [BaseRichTextConverter::OPTION_IMAGE_AS_LINK => true],
        );
    }

    public function testConvertAudioAsText(): void
    {
        $this->assertConversionResult(
            'Test ![Audio title](https://www.humhub.com/static/sample.mp3 audio)',
            '<p>Test Audio title</p>',
            [BaseRichTextConverter::OPTION_IMAGE_AS_LINK => true, BaseRichTextConverter::OPTION_LINK_AS_TEXT => true],
        );
    }

    public function testConvertAudioWithAllOptions(): void
    {
        $this->assertConversionResult(
            'Test ![Audio title><](http://localhost/static/sample.mp3 audio controls autoplay muted loop)',
            '<p>Test <audio class="d-block mx-auto" src="http://localhost/static/sample.mp3" title="Audio title" controls autoplay muted loop></audio></p>',
        );
    }

    /*
     * Emoji
     */

    public function testConvertEmojiToUtf8Text(): void
    {
        $this->assertConversionResult(
            "Test emoji :smile:",
            "<p>Test emoji 😄</p>",
        );
    }

    /*
     * Mentioning
     */
    public function testMentioningToHtml(): void
    {
        $user = User::findOne(['id' => 1]);

        $this->assertConversionResult(
            'Test mention ' . MentioningExtension::buildMentioning($user),
            '<p>Test mention <a href="http://localhost/index-test.php?r=user%2Fprofile&amp;cguid=01e50e0d-82cd-41fc-8b0c-552392f5839c" target="_blank" rel="nofollow noreferrer noopener">@Admin Tester</a></p>',
        );
    }

    public function testMentionNotFound(): void
    {
        $this->assertConversionResult(
            'Test non-existing mention [Non Existing](mention:xyz "...")',
            "<p>Test non-existing mention @Non Existing</p>",
        );
    }

    public function testMentionInActiveUser(): void
    {
        $user = User::findOne(['id' => 2]);
        $user->updateAttributes(['status' => User::STATUS_DEACTIVATED]);

        $this->assertConversionResult(
            'Test mention ' . MentioningExtension::buildMentioning($user),
            "<p>Test mention @" . $user->getDisplayName() . "</p>",
        );
    }

    /*
    * file-guid extension
    */
    public function testFileGuidText(): void
    {
        $guid = UUID::v4();
        $file = new File([
            'guid' => $guid,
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
            'Test file [Test File](file-guid:' . $guid . ')',
            '<p>Test file <a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=xxx" target="_blank" rel="nofollow noreferrer noopener">Test File</a></p>',
        );
    }

    public function testFileNotFound(): void
    {
        $this->assertConversionResult(
            'Test file [Test File](file-guid:doesNotExist)',
            "<p>Test file Test File</p>",
        );
    }

    public function testImageFileA(): void
    {
        $guid = UUID::v4();
        $file = new File([
            'guid' => $guid,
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
            'Test file ![Test File](file-guid:' . $guid . ')',
            '<p>Test file <img src="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=xxx" alt="Test File"></p>',
        );
    }

    public function testImageFileWithRightAlign(): void
    {
        $guid = UUID::v4();
        $file = new File([
            'guid' => $guid,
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
            'Test file ![Test File>](file-guid:' . $guid . ')',
            '<p>Test file <img class="float-end" src="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=xxx" alt="Test File"></p>',
        );
    }

    public function testDataImage(): void
    {
        // DATA images are currently not supported
        $this->assertConversionResult(
            '![](data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAUAAAAFCAYAAACNbyblAAAAHElEQVQI12P4//8/w38GIAXDIBKE0DHxgljNBAAO9TXL0Y4OHwAAAABJRU5ErkJggg==)',
            '<p></p>',
        );
    }

    public function testImageFileWithLeftAlign(): void
    {
        $guid = UUID::v4();
        $file = new File([
            'guid' => $guid,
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
            'Test file ![Test File<](file-guid:' . $guid . ')',
            '<p>Test file <img class="float-start" src="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=xxx" alt="Test File"></p>',
        );
    }

    public function testImageFileWithCenterAlign(): void
    {
        $guid = UUID::v4();
        $file = new File([
            'guid' => $guid,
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
            'Test file ![Test File><](file-guid:' . $guid . ')',
            '<p>Test file <img class="d-block mx-auto" src="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=xxx" alt="Test File"></p>',
        );
    }

    public function testImageFileNotFound(): void
    {
        $this->assertConversionResult(
            'Test file ![Test File><](file-guid:doesNotExist)',
            "<p>Test file Test File</p>",
        );
    }


    /*
     * oembed extension
     */
    public function testConvertOembed(): void
    {
        $this->assertConversionResult(
            '[https://www.youtube.com/watch?v=xxxy](oembed:https://www.youtube.com/watch?v=xxxy)',
            '<p><a href="https://www.youtube.com/watch?v=xxxy" target="_blank" rel="nofollow noreferrer noopener">https://www.youtube.com/watch?v=xxxy</a></p>',
        );
    }

    /*
     * marks
     */
    public function testConvertMarkBold1(): void
    {
        $this->assertConversionResult(
            'This is **bold**',
            "<p>This is <strong>bold</strong></p>",
        );
    }

    public function testConvertMarkBold2(): void
    {
        $this->assertConversionResult(
            'This is __bold__',
            "<p>This is <strong>bold</strong></p>",
        );
    }

    public function testConvertMarkItalic1(): void
    {
        $this->assertConversionResult(
            'This is _italic_',
            "<p>This is <em>italic</em></p>",
        );
    }

    public function testConvertMarkItalic2(): void
    {
        $this->assertConversionResult(
            'This is *italic*',
            "<p>This is <em>italic</em></p>",
        );
    }

    public function testConvertMarkInlineCode(): void
    {
        $this->assertConversionResult(
            'This is `inline code`',
            "<p>This is <code>inline code</code></p>",
        );
    }

    public function testConvertMarkStrike(): void
    {
        $this->assertConversionResult(
            'This is ~~strikethrough text~~',
            "<p>This is <del>strikethrough text</del></p>",
        );
    }

    /*
     * Lists
     */
    public function testConvertOrderedList(): void
    {
        $expected = "<p>This is a list</p>\r\n";
        $expected .= "<ol start=\"1\">" . PHP_EOL;
        $expected .= "<li>First Element</li>" . PHP_EOL;
        $expected .= "<li>Second Element</li>" . PHP_EOL;
        $expected .= "</ol>";

        $this->assertConversionResult(
            "This is a list\n\n1. First Element\n2. Second Element",
            $expected,
        );
    }

    public function testConvertUnorderedList(): void
    {
        $expected = "<p>This is a list</p>" . PHP_EOL;
        $expected .= "<ul>" . PHP_EOL;
        $expected .= "<li>First Element</li>" . PHP_EOL;
        $expected .= "<li>Second Element</li>" . PHP_EOL;
        $expected .= "</ul>";

        $this->assertConversionResult(
            "This is a list\n\n- First Element\n- Second Element",
            $expected,
        );
    }

    public function testConvertUnorderedSubList(): void
    {
        $expected = "<p>This is a list</p>" . PHP_EOL;
        $expected .= "<ul>" . PHP_EOL;
        $expected .= "<li>First Element<ul>" . PHP_EOL;
        $expected .= "<li>First Sub Element</li>" . PHP_EOL;
        $expected .= "</ul>" . PHP_EOL;
        $expected .= "</li>" . PHP_EOL;
        $expected .= "<li>Second Element</li>" . PHP_EOL;
        $expected .= "</ul>";

        $this->assertConversionResult(
            "This is a list\n\n- First Element\n   - First Sub Element\n- Second Element",
            $expected,
        );
    }

    public function testConvertUnorderedMultipleSubItems(): void
    {
        $expected = "<p>This is a list</p>" . PHP_EOL;
        $expected .= "<ul>" . PHP_EOL;
        $expected .= "<li>First Element<ul>" . PHP_EOL;
        $expected .= "<li>First Sub Element</li>" . PHP_EOL;
        $expected .= "<li>Second Sub Element</li>" . PHP_EOL;
        $expected .= "</ul>" . PHP_EOL;
        $expected .= "</li>" . PHP_EOL;
        $expected .= "<li>Second Element</li>" . PHP_EOL;
        $expected .= "</ul>";

        $this->assertConversionResult(
            "This is a list\n\n- First Element\n   - First Sub Element\n   - Second Sub Element\n- Second Element",
            $expected,
        );
    }

    public function testConvertUnorderedMultipleLevelSubItems(): void
    {
        $expected = "<p>This is a list</p>" . PHP_EOL;
        $expected .= "<ul>" . PHP_EOL;
        $expected .= "<li>First Element<ul>" . PHP_EOL;
        $expected .= "<li>First Sub Element<ul>" . PHP_EOL;
        $expected .= "<li>Second <strong>Level Sub</strong> Element</li>" . PHP_EOL;
        $expected .= "</ul>" . PHP_EOL;
        $expected .= "</li>" . PHP_EOL;
        $expected .= "</ul>" . PHP_EOL;
        $expected .= "</li>" . PHP_EOL;
        $expected .= "<li>Second Element</li>" . PHP_EOL;
        $expected .= "</ul>";

        $this->assertConversionResult(
            "This is a list\n\n- First Element\n   - First Sub Element\n      - Second **Level Sub** Element\n- Second Element",
            $expected,
        );
    }

    /*
    * Tables
    */
    public function testConvertTableWithAlignment(): void
    {
        $expected = "<table>" . PHP_EOL . "<thead>" . PHP_EOL . "<tr><th>Tables</th><th align=\"center\">Are</th><th align=\"right\">Cool</th></tr>" . PHP_EOL . "</thead>" . PHP_EOL;
        $expected .= "<tbody>" . PHP_EOL . "<tr><td>col 3 is</td><td align=\"center\">right-aligned</td><td align=\"right\">$1600</td></tr>" . PHP_EOL . "</tbody>" . PHP_EOL;
        $expected .= "</table>";

        $this->assertConversionResult(
            "| Tables | Are | Cool |\n| ------------- |:-------------:| -----:|\n| col 3 is | right-aligned | $1600 |",
            $expected,
        );
    }

    /*
     * Tables
     */

    /**
     * @skip see https://github.com/cebe/markdown/issues/179
     */
    public function testConvertTableWithoutBodyAtEnd(): void
    {
        $expected = "<table>" . PHP_EOL . "<thead>" . PHP_EOL . "<tr><th>Tables</th><th>Are</th><th>Cool</th></tr>" . PHP_EOL . "</thead>" . PHP_EOL;
        $expected .= "<tbody>" . PHP_EOL . "</tbody>" . PHP_EOL;
        $expected .= "</table>";

        $this->assertConversionResult(
            "| Tables | Are | Cool |\n| ------------- | ------------- | ----- |",
            $expected,
        );
    }

    /**
     * @skip see https://stackoverflow.com/questions/57800619/htmlpurifier-keeps-removing-my-tables-what-is-the-right-config
     * Tables without tbody are not allowed in HTML spec
     */
    public function testConvertTableWithoutTd(): void
    {
        $expected = "<table>" . PHP_EOL . "<thead>" . PHP_EOL . "<tr><th>Tables</th><th>Are</th><th>Cool</th></tr>" . PHP_EOL . "</thead>" . PHP_EOL;
        $expected .= "<tbody>" . PHP_EOL . "</tbody>" . PHP_EOL;
        $expected .= "</table>";

        $this->assertConversionResult(
            "| Tables | Are | Cool |\n| ------------- | ------------- | ----- |\n",
            $expected,
        );
    }

    public function testConvertExcludeTable(): void
    {
        $this->assertConversionResult(
            "| Tables | Are | Cool |\n| ------------- | ------------- | ----- |\n| col 3 is | right-aligned | $1600 |",
            '',
            ['exclude' => ['table']],
        );
    }

    public function testConvertTableWithInlineMark(): void
    {
        $expected = "<table>" . PHP_EOL . "<thead>" . PHP_EOL . "<tr><th>Tables</th><th>Are</th><th>Cool</th></tr>" . PHP_EOL . "</thead>" . PHP_EOL;
        $expected .= "<tbody>" . PHP_EOL . "<tr><td>col 3 is</td><td><strong>right</strong>-aligned</td><td>$1600</td></tr>" . PHP_EOL . "</tbody>" . PHP_EOL;
        $expected .= "</table>";

        $this->assertConversionResult(
            "Tables | Are | Cool  |\n| ------------- | ------------- | ----- |\n| col 3 is | **right**-aligned | $1600 |",
            $expected,
        );
    }


    /*
     * encoding
     */

    public function testConvertSpecialCharacters(): void
    {
        $this->assertConversionResult(
            "Test special chars like & or <test>",
            "<p>Test special chars like &amp; or &lt;test&gt;</p>",
        );
    }

    /*
     * Quote
     */
    public function testConvertBlockQuote(): void
    {
        $this->assertConversionResult(
            "> This is a quote",
            "<blockquote><p>This is a quote</p>" . PHP_EOL . "</blockquote>",
        );
    }

    public function testConvertBlockNestedQuote(): void
    {
        $this->assertConversionResult(
            "> This is a quote \n>\n> > within a quote",
            "<blockquote><p>This is a quote </p>" . PHP_EOL . "<blockquote><p>within a quote</p>" . PHP_EOL . "</blockquote>" . PHP_EOL . "</blockquote>",
        );
    }

    /*
     * Code block
     */
    public function testConvertBlockCodeBlock(): void
    {
        $this->assertConversionResult(
            "```\nThis is a code block\n```",
            "<pre><code>This is a code block" . PHP_EOL . "</code></pre>",
        );
    }

    public function testConvertBlockCodeBlockWithLanguage(): void
    {
        $this->assertConversionResult(
            "```html\n<b>This is a code block</b>\n```",
            "<pre><code class=\"language-html\">&lt;b&gt;This is a code block&lt;/b&gt;" . PHP_EOL . "</code></pre>",
        );
    }

    /*
    * Headline
    */

    public function testConvertBlockHeadline(): void
    {
        $this->assertConversionResult(
            "# First order headline",
            "<h1>First order headline</h1>",
        );
    }

    public function testConvertBlockHeadlineSecondLevel(): void
    {
        $this->assertConversionResult(
            "## First order headline",
            "<h2>First order headline</h2>",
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
            "<p>&lt;div&gt;This is html&lt;/div&gt;</p>",
        );
    }

    public function testConvertHtmlBlockInHeadline(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "## <div>This is html</div>",
            "<h2>&lt;div&gt;This is html&lt;/div&gt;</h2>",
        );
    }

    public function testConvertInlineHtml(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "This is <em>bold text</em>",
            "<p>This is &lt;em&gt;bold text&lt;/em&gt;</p>",
        );
    }

    /*
    * Hard break
    */

    public function testHardBreak(): void
    {
        $this->assertConversionResult(
            "Test\\\nBreak",
            "<p>Test<br>" . PHP_EOL . "Break</p>",
        );
    }

    public function testHtmlBreak(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "This is <br> was a hard line break",
            "<p>This is <br> was a hard line break</p>",
        );
    }

    public function testMultipleHtmlBreak(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            'This is <br> was a hard <br /> line break',
            "<p>This is <br> was a hard <br> line break</p>",
        );
    }

    public function testConvertBreakInHtmlBlock(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "<div>This is <br> html</div>",
            "<p>&lt;div&gt;This is <br>" . PHP_EOL . " html&lt;/div&gt;</p>",
        );
    }

    public function testParagraph(): void
    {
        $this->assertConversionResult(
            "Paragraph1\n\nParagraph2",
            "<p>Paragraph1</p>" . PHP_EOL . "<p>Paragraph2</p>",
        );
    }

    /*
     * new line seperation of blocks
     */
    public function testParagraphs(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "Paragraph1\n\nParagraph2\n\nParagraph3 with\\\nnew line",
            "<p>Paragraph1</p>" . PHP_EOL . "<p>Paragraph2</p>" . PHP_EOL . "<p>Paragraph3 with<br>" . PHP_EOL . "new line</p>",
        );
    }

    public function testCodeBlockAfterParagraph(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "Paragraph1\n\n```\ncode block\n```",
            "<p>Paragraph1</p>" . PHP_EOL . "<pre><code>code block" . PHP_EOL . "</code></pre>",
        );
    }

    public function testParagraphAfterCodeBlock(): void
    {
        // Tags are not stripped since the richtext does not support html and interprets html as normal text
        $this->assertConversionResult(
            "```\ncode block\n```\n\nParagraph1",
            "<pre><code>code block" . PHP_EOL . "</code></pre>" . PHP_EOL . "<p>Paragraph1</p>",
        );
    }

    public function testCachedResult(): void
    {
        $this->assertConversionResult('TestXY', '<p>TestXY</p>', [BaseRichTextConverter::OPTION_CACHE_KEY => 'myResult']);
        $this->assertConversionResult('', '<p>TestXY</p>', [BaseRichTextConverter::OPTION_CACHE_KEY => 'myResult']);
    }

    public function testMixedConverterCachedResult(): void
    {
        $this->assertConversionResult('TestXY', '<p>TestXY</p>', [BaseRichTextConverter::OPTION_CACHE_KEY => 'myResult']);
        /** @noinspection PhpUnhandledExceptionInspection */
        $test = RichText::convert('TestXY', AbstractRichText::FORMAT_PLAINTEXT, [BaseRichTextConverter::OPTION_CACHE_KEY => 'myResult']);
        static::assertSame('TestXY', $test);
    }

    /*
     * HTML in the richtext is encoded on every path
     */

    public function testImageTextPrintedAsTextIsEncoded(): void
    {
        $this->assertConversionResult(
            'Test ![<b>Alt</b> Text] ![<b>Alt</b> Text]() ![<b>Alt</b> Text>]',
            '<p>Test &lt;b&gt;Alt&lt;/b&gt; Text &lt;b&gt;Alt&lt;/b&gt; Text &lt;b&gt;Alt&lt;/b&gt; Text</p>',
        );

        $this->assertConversionResult(
            'Test ![<b>Alt</b> Text><](file-guid:doesNotExist) ![<b>Alt</b> Text](mention:doesNotExist)',
            '<p>Test &lt;b&gt;Alt&lt;/b&gt; Text @&lt;b&gt;Alt&lt;/b&gt; Text</p>',
        );

        $this->assertConversionResult(
            'Test ![<b>Alt</b> Text](https://www.humhub.com/static/img/logo.png)',
            '<p>Test <a href="https://www.humhub.com/static/img/logo.png" target="_blank" rel="nofollow noreferrer noopener">&lt;b&gt;Alt&lt;/b&gt; Text</a></p>',
            [BaseRichTextConverter::OPTION_IMAGE_AS_LINK => true],
        );

        $this->assertConversionResult(
            'Test ![<b>Alt</b> Text](https://www.humhub.com/static/img/logo.png)',
            '<p>Test &lt;b&gt;Alt&lt;/b&gt; Text</p>',
            [BaseRichTextConverter::OPTION_IMAGE_AS_LINK => true, BaseRichTextConverter::OPTION_LINK_AS_TEXT => true],
        );
    }

    public function testImageTextOfFileIsEncodedOnce(): void
    {
        $file = new File(['file_name' => 'text.jpg', 'mime_type' => 'image/jpeg']);
        $this->assertTrue($file->save());

        $this->assertConversionResult(
            'Test ![Alt & <b>Text</b>>](file-guid:' . $file->guid . ')',
            '<p>Test <img class="float-end" src="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $file->guid . '&amp;hash_sha1=" alt="Alt &amp; &lt;b&gt;Text&lt;/b&gt;"></p>',
        );
    }

    public function testEscapedHtmlIsEncoded(): void
    {
        $this->assertConversionResult(
            'Test \<b\>x\</b\> \*y\*',
            '<p>Test &lt;b&gt;x&lt;/b&gt; *y*</p>',
        );
    }

    public function testHtmlBeyondNestingLimitIsEncoded(): void
    {
        $result = RichText::convert(str_repeat('> ', 40) . '<b>x</b> **<em>y</em>**', RichText::FORMAT_HTML);

        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $result);
        $this->assertStringNotContainsString('<b>', $result);
        $this->assertStringNotContainsString('<em>', $result);
    }

    public function testUrlIsEncoded(): void
    {
        $this->assertConversionResult(
            'Test <http://x/<b>x</b>> http://x/(<b>y</b>)',
            '<p>Test http://x/&lt;bx&lt;/b&gt;&gt; http://x/(&lt;b&gt;y&lt;/b&gt;)</p>',
        );
    }

    public function testCodeBlockLanguageIsEncoded(): void
    {
        $this->assertConversionResult(
            "```x\"><b>y</b>\ncode\n```",
            "<pre><code class=\"language-x&quot;&gt;&lt;b&gt;y&lt;/b&gt;\">code" . PHP_EOL . "</code></pre>",
        );
    }

    public function testEmailIsEncoded(): void
    {
        $this->assertConversionResult(
            'Test <x"title=\'@a.bc>',
            '<p>Test <a href="mailto:x">x"title=\'@a.bc</a></p>',
        );
    }

    public function testMentionedDisplayNameIsEncoded(): void
    {
        $user = User::findOne(['id' => 1]);
        $user->profile->updateAttributes(['firstname' => '<a', 'lastname' => 'href=//evil.example>Log in</a>']);
        $user = User::findOne(['id' => 1]);

        $this->assertConversionResult(
            'Test mention ' . MentioningExtension::buildMentioning($user),
            '<p>Test mention <a href="http://localhost/index-test.php?r=user%2Fprofile&amp;cguid=01e50e0d-82cd-41fc-8b0c-552392f5839c" target="_blank" rel="nofollow noreferrer noopener">@&lt;a href=//evil.example&gt;Log in&lt;/a&gt;</a></p>',
        );

        $this->assertEquals(
            'Test mention @<a href=//evil.example>Log in</a>(' . $user->createUrl(null, [], true) . ')',
            RichText::convert('Test mention ' . MentioningExtension::buildMentioning($user), RichText::FORMAT_PLAINTEXT),
        );
    }

    /*
     * HR
     */

    public function testConvertHR(): void
    {
        $this->assertConversionResult(
            "---",
            "<hr>",
        );
    }

    private function assertConversionResult(string $markdown, $expected = null, $options = []): void
    {
        $expected ??= $markdown;

        /** @noinspection PhpUnhandledExceptionInspection */
        $result = RichText::convert($markdown, RichText::FORMAT_HTML, $options);

        // Currently relative image
        static::assertSame(
            trim(str_replace(["\n", "\r"], '', $expected)),
            trim(str_replace(["\n", "\r"], '', $result)),
        );
    }
}
