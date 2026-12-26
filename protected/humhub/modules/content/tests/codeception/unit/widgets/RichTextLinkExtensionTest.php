<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\modules\content\widgets\richtext\extensions\link\RichTextLinkExtension;
use humhub\modules\content\widgets\richtext\extensions\mentioning\MentioningExtension;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class RichTextLinkExtensionTest extends HumHubDbTestCase
{
    /*
     * Links
     */

    // TODO: test RichTextLinKExtensionMatch with addition (e.g. image size)

    public function testParseSimpleLinkExtension(): void
    {
        $text = '[Text](my-extension:extensionId "title")';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEquals('Text', $matches[0]->getText());
        static::assertEquals('my-extension', $matches[0]->getExtensionKey());
        static::assertEquals('extensionId', $matches[0]->getExtensionId());
        static::assertEquals('title', $matches[0]->getTitle());
        static::assertEmpty($matches[0]->getAddition());
    }

    public function testParseLinkExtensionWithEmptyText(): void
    {
        $text = '[](my-extension:extensionId "title")';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEmpty($matches[0]->getText());
        static::assertEquals('my-extension', $matches[0]->getExtensionKey());
        static::assertEquals('extensionId', $matches[0]->getExtensionId());
        static::assertEquals('title', $matches[0]->getTitle());
        static::assertEmpty($matches[0]->getAddition());
    }

    public function testParseLinkExtensionWithEmptyExtensionId(): void
    {
        $text = '[Text](my-extension: "title")';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEquals('Text', $matches[0]->getText());
        static::assertEquals('my-extension', $matches[0]->getExtensionKey());
        static::assertEmpty($matches[0]->getExtensionId());
        static::assertEquals('title', $matches[0]->getTitle());
        static::assertEmpty($matches[0]->getAddition());
    }

    public function testParseLinkExtensionWithEmptyTitle(): void
    {
        $text = '[Text](my-extension:extensionId "")';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEquals('Text', $matches[0]->getText());
        static::assertEquals('my-extension', $matches[0]->getExtensionKey());
        static::assertEquals('extensionId', $matches[0]->getExtensionId());
        static::assertEmpty($matches[0]->getTitle());
        static::assertEmpty($matches[0]->getAddition());
    }

    public function testParseLinkExtensionWithoutTitle(): void
    {
        $text = '[Text](my-extension:extensionId)';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEquals('Text', $matches[0]->getText());
        static::assertEquals('my-extension', $matches[0]->getExtensionKey());
        static::assertEquals('extensionId', $matches[0]->getExtensionId());
        static::assertEmpty($matches[0]->getTitle());
        static::assertEmpty($matches[0]->getAddition());
    }

    public function testParseLinkExtensionWithtAddition(): void
    {
        $text = '[Text](my-extension:extensionId "title" 150x150)';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEquals('Text', $matches[0]->getText());
        static::assertEquals('my-extension', $matches[0]->getExtensionKey());
        static::assertEquals('extensionId', $matches[0]->getExtensionId());
        static::assertEquals('title', $matches[0]->getTitle());
        static::assertEquals('150x150', $matches[0]->getAddition());
    }

    public function testParseLinkExtensionWithoutTitleAndWithAddition(): void
    {
        $text = '[Text](my-extension:extensionId 150x150)';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEquals('Text', $matches[0]->getText());
        static::assertEquals('my-extension', $matches[0]->getExtensionKey());
        static::assertEquals('extensionId', $matches[0]->getExtensionId());
        static::assertEmpty($matches[0]->getTitle());
        static::assertEquals('150x150', $matches[0]->getAddition());
    }

    public function testParseLinkExtensionWithoutTitleAndExtensionIdAndWithAddition(): void
    {
        $text = '[Text](my-extension: 150x150)';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEquals('Text', $matches[0]->getText());
        static::assertEquals('my-extension', $matches[0]->getExtensionKey());
        static::assertEmpty($matches[0]->getExtensionId());
        static::assertEmpty($matches[0]->getTitle());
        static::assertEquals('150x150', $matches[0]->getAddition());
    }

    public function testExtensionTargetUrl(): void
    {
        static::assertSame('https://example.com/a?b=c', RichTextLinkExtension::getExtensionTargetUrl('my-extension:https://example.com/a?b=c'));
        static::assertSame('http://example.com', RichTextLinkExtension::getExtensionTargetUrl('my-extension:http://example.com'));
        static::assertNull(RichTextLinkExtension::getExtensionTargetUrl('my-extension:some-id'));
        static::assertNull(RichTextLinkExtension::getExtensionTargetUrl('https://example.com'));
        static::assertNull(RichTextLinkExtension::getExtensionTargetUrl('javascript:https://example.com'));
        static::assertNull(RichTextLinkExtension::getExtensionTargetUrl('mailto:https://example.com'));
        static::assertNull(RichTextLinkExtension::getExtensionTargetUrl(''));
        static::assertNull(RichTextLinkExtension::getExtensionTargetUrl(null));

        foreach (RichTextLinkExtension::NON_EXTENSION_SCHEMES as $scheme) {
            static::assertNull(RichTextLinkExtension::getExtensionTargetUrl(strtoupper($scheme) . ':https://example.com'));
        }
    }

    public function testNonExtensionSchemesMatchTheEditor(): void
    {
        $source = file_get_contents(Yii::getAlias('@humhub/resources/js/richtext/core/util/linkUtil.js'));
        static::assertSame(1, preg_match('/NON_EXTENSION_SCHEMES = \[([^\]]+)\]/', $source, $match));

        static::assertSame(
            RichTextLinkExtension::NON_EXTENSION_SCHEMES,
            array_map(static fn(string $scheme): string => trim($scheme, " '"), explode(',', $match[1])),
        );
    }

    public function testParseLinkExtensionWithEscapedBracketInText(): void
    {
        $text = '[Te\[xt](my-extension:extensionId "title")';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEquals('Te\[xt', $matches[0]->getText());
        static::assertEquals('extensionId', $matches[0]->getExtensionId());
    }

    public function testParseLinkExtensionWithBracketsInText(): void
    {
        $texts = [
            // As the editor writes the name of a file
            'Photo \\[1\\].jpg',
            'a \\] b',
            'a \\\\',
            // Also a link in the browser
            'Photo [1].jpg',
            '[draft] a [b] [c \\] d]',
        ];

        foreach ($texts as $label) {
            foreach (['', '!'] as $prefix) {
                $text = 'x ' . $prefix . '[' . $label . '](my-extension:extensionId "title") y';
                $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
                static::assertCount(1, $matches, $text);
                static::assertSame($label, $matches[0]->getText());
                static::assertSame('extensionId', $matches[0]->getExtensionId());
                static::assertSame('title', $matches[0]->getTitle());
                static::assertSame('x  y', RichTextLinkExtension::replaceLinkExtension($text, 'my-extension', fn($match): string => ''));
            }
        }
    }

    public function testParseLinkExtensionInTextOfLink(): void
    {
        // As in the browser, the inner link is the link
        $text = '[a [Text](my-extension:inner) b](my-extension:outer)';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertSame('inner', $matches[0]->getExtensionId());
    }

    public function testParseLinkExtensionStartsAtLastUnescapedBracket(): void
    {
        // As in the rich text renderer of the browser, "[a " is no part of the link
        $text = '[a [Text](my-extension:extensionId "title")';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEquals('[Text](my-extension:extensionId "title")', $matches[0]->getFull());
        static::assertEquals('Text', $matches[0]->getText());
        static::assertEquals('[a ', RichTextLinkExtension::replaceLinkExtension($text, 'my-extension', fn($match): string => ''));
    }

    public function testParseUnclosedLinkExtension(): void
    {
        $text = '[Text](my-extension:extensionId "title" 150x150';
        static::assertCount(0, RichTextLinkExtension::scanLinkExtension($text, 'my-extension'));
        static::assertCount(0, RichTextLinkExtension::scanLinkExtension($text));

        $text .= ' [Text2](my-extension:extensionId2)';
        $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
        static::assertCount(1, $matches);
        static::assertEquals('Text', $matches[0]->getText());
        static::assertEquals('extensionId', $matches[0]->getExtensionId());
        static::assertEquals('title', $matches[0]->getTitle());
        static::assertEquals('150x150 [Text2](my-extension:extensionId2', $matches[0]->getAddition());
    }

    public function testParseLongTextWithoutLinkExtension(): void
    {
        $texts = [
            // Opening brackets only, the ")" keeps PCRE from rejecting the text right away
            str_repeat('[', 130000) . '])',
            // Unclosed link extensions
            '![)](my-extension:' . str_repeat('"', 130000),
            '![)](my-extension:' . str_repeat('a', 130000),
            str_repeat('[a', 65000) . '])',
            '[' . str_repeat('[a]', 43000) . ')',
            str_repeat('[[a]', 32000) . ')',
            '[' . str_repeat('\\]', 65000) . ')',
            str_repeat('[', 100) . ')](my-extension:' . str_repeat('"', 130000),
        ];

        foreach ($texts as $text) {
            $start = microtime(true);
            $matches = RichTextLinkExtension::scanLinkExtension($text, 'my-extension');
            $result = RichTextLinkExtension::replaceLinkExtension($text, null, fn($match): string => '');
            $duration = microtime(true) - $start;

            static::assertSame(PREG_NO_ERROR, preg_last_error(), substr($text, 0, 20));
            static::assertCount(0, $matches);
            static::assertSame($text, $result);
            // Takes milliseconds when the pattern is matched in linear time, seconds otherwise
            static::assertLessThan(0.5, $duration, substr($text, 0, 20));
        }
    }

    public function testBuildSimpleLinkExtensionString(): void
    {
        $result = MentioningExtension::buildExtensionLink('Text', 'extensionId', 'title');
        static::assertSame('[Text](mention:extensionId "title")', $result);
    }

    public function testBuildSimpleLinkExtensionStringWithAddition(): void
    {
        $result = MentioningExtension::buildExtensionLink('Text', 'extensionId', 'title', '150x150');
        static::assertSame('[Text](mention:extensionId "title" 150x150)', $result);
    }

    public function testBuildSimpleLinkExtensionStringWithoutTitleAndWithAddition(): void
    {
        $result = MentioningExtension::buildExtensionLink('Text', 'extensionId', null, '150x150');
        static::assertSame('[Text](mention:extensionId 150x150)', $result);
    }

}
