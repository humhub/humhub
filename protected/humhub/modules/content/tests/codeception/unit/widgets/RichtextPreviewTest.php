<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\modules\content\widgets\richtext\RichText;
use tests\codeception\_support\HumHubDbTestCase;

class RichtextPreviewTest extends HumHubDbTestCase
{
    public function testStripHtml(): void
    {
        $this->assertSame('&lt;b&gt;Test&lt;/b&gt;', RichText::preview('<b>Test</b>'));
    }

    public function testNewLine(): void
    {
        $this->assertSame('Te\\nst', RichText::preview('Te\\nst'));
    }

    public function testAmpEntity(): void
    {
        $this->assertSame('test &amp; test', RichText::preview('test & test'));
    }

    public function testQuoteEntity(): void
    {
        $this->assertSame('test &#039; test', RichText::preview('test \' test'));
    }

    public function testSimpleLink(): void
    {
        $this->assertSame('Test: Github', RichText::preview('Test: [Github](https://github.com)'));
    }

    public function testEmoji(): void
    {
        $this->assertSame('Test: 😃', RichText::preview('Test: :smiley:'));
    }

    public function testMultipleEmoji(): void
    {
        $this->assertSame('Test: 😃 😍 👎', RichText::preview('Test: :smiley: :heart_eyes: :-1:'));
    }

    public function testMentioning(): void
    {
        $this->assertSame('Test: @Admin Tester', RichText::preview('Test: [Admin Tester](mention:01e50e0d-82cd-41fc-8b0c-552392f5839c "/humhub/develop/index.php?r=user%2Fprofile&cguid=01e50e0d-82cd-41fc-8b0c-552392f5839c")'));
    }
}
