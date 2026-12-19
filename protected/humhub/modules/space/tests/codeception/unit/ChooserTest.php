<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\space;

use humhub\modules\space\widgets\Chooser;
use tests\codeception\_support\HumHubDbTestCase;

class ChooserTest extends HumHubDbTestCase
{
    public function testDefaultLabelAndIcon(): void
    {
        $this->becomeUser('User1');

        $html = Chooser::widget();

        $this->assertStringContainsString('aria-label="My Spaces"', $html);
        $this->assertStringContainsString('ti-circle-dot', $html);
    }

    public function testLabelAndIconSetByAModule(): void
    {
        $this->becomeUser('User1');

        $html = Chooser::widget(['label' => 'My <communities>', 'icon' => 'rocket']);

        $this->assertStringContainsString('aria-label="My &lt;communities&gt;"', $html);
        $this->assertStringContainsString('<br>My &lt;communities&gt;</div>', $html);
        $this->assertStringNotContainsString('My Spaces', $html);
        $this->assertStringContainsString('ti-rocket', $html);
        $this->assertStringNotContainsString('ti-circle-dot', $html);
    }
}
