<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\modules\content\helpers\ContentContainerHelper;
use humhub\modules\content\tests\codeception\unit\widgets\WallStreamModuleEntryTestWidget;
use humhub\modules\post\models\Post;
use tests\codeception\_support\HumHubDbTestCase;

/**
 * The header of a module's stream entry: its icon and its title link to the same place.
 */
class WallStreamModuleEntryWidgetTest extends HumHubDbTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // The current container is static and outlives a test
        ContentContainerHelper::setCurrent(null);
    }

    public function testIconLinkIsNoTabStopAndHiddenFromAssistiveTechnology(): void
    {
        $this->becomeUser('Admin');
        $post = Post::findOne(['id' => 1]);

        $html = WallStreamModuleEntryTestWidget::widget(['model' => $post]);

        $this->assertSame(1, preg_match('#<div class="wall-entry-header-image[^"]*">\s*(<a [^>]*>)<i [^>]*></i></a>#', $html, $matches));
        $iconLink = $matches[1];
        $this->assertStringContainsString('aria-hidden="true"', $iconLink);
        $this->assertStringContainsString('tabindex="-1"', $iconLink);
        $this->assertStringNotContainsString('aria-label', $iconLink);

        // The title is the one named link to the entry
        $this->assertSame(1, preg_match('#href="([^"]+)"#', $iconLink, $href));
        $this->assertMatchesRegularExpression(
            '#<h2 [^>]*class="h4 mt-0 wall-entry-title"[^>]*>\s*<a href="' . preg_quote($href[1], '#') . '">Module entry title</a>#',
            $html,
        );
    }
}
