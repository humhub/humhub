<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\modules\content\widgets\richtext\RichText;
use tests\codeception\_support\HumHubDbTestCase;
use yii\base\InvalidConfigException;

/**
 * Tests the genuinely unencoded short text conversion (FORMAT_SHORT_TEXT /
 * RichTextToShortTextConverter). The result must not be HTML encoded — for the
 * encoded preview (FORMAT_SHORT_HTML, legacy FORMAT_SHORTTEXT) see
 * RichTextShortTextConverterTest.
 */
class RichTextToShortTextConverterTest extends HumHubDbTestCase
{
    /**
     * @throws InvalidConfigException
     */
    public function testSpecialCharsRemainUnencoded(): void
    {
        $this->assertConversionResult(
            "Test special chars like & or <test>>",
            "Test special chars like & or <test>>",
        );
    }

    /**
     * @throws InvalidConfigException
     */
    public function testConvertLinkWithSpecialCharRemainsUnencoded(): void
    {
        $this->assertConversionResult(
            'Test [Link &< Link](https://www.humhub.com/de)',
            "Test Link &< Link",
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

    /**
     * @throws InvalidConfigException
     */
    public function testShortHtmlFormatStaysEncoded(): void
    {
        static::assertEquals(
            "Test Link &amp;&lt; Link",
            RichText::convert('Test [Link &< Link](https://www.humhub.com/de)', RichText::FORMAT_SHORT_HTML),
        );
    }

    /**
     * @throws InvalidConfigException
     */
    private function assertConversionResult(string $markdown, $expected = null, $options = []): void
    {
        $result = RichText::convert($markdown, RichText::FORMAT_SHORT_TEXT, $options);

        static::assertEquals($expected ?? $markdown, $result);
    }
}
