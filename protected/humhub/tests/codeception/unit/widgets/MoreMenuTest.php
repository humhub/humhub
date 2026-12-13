<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\widgets;

use humhub\components\Event;
use humhub\widgets\menu\LeftNavigation;
use humhub\widgets\menu\MenuLink;
use humhub\widgets\menu\MoreMenu;
use humhub\widgets\TopMenu;
use tests\codeception\_support\HumHubDbTestCase;

/**
 * The "more" menu of a nav on one line (`.nav-overflow`), and the menus that end with it.
 *
 * @since 1.20
 */
class MoreMenuTest extends HumHubDbTestCase
{
    protected $fixtureConfig = ['default'];

    public function testAHiddenDropdownWithANamedIconOnlyToggle(): void
    {
        $html = MoreMenu::widget();

        $this->assertSame(
            '<li class="nav-item nav-overflow-more dropdown" hidden>'
            . '<button type="button" class="nav-link" title="More" aria-haspopup="menu" aria-expanded="false" data-bs-toggle="dropdown" data-bs-popper-config=\'{"strategy":"fixed"}\' aria-label="More">'
            . '<i class="ti ti-menu-2" aria-hidden="true"></i></button>'
            . '<ul class="dropdown-menu dropdown-menu-end"></ul></li>',
            $html,
        );
    }

    public function testTheLabelIconAndShownLabel(): void
    {
        $html = MoreMenu::widget(['label' => 'More & co', 'icon' => 'dots', 'showLabel' => true]);

        // A visible label names the button: no `aria-label` or `title` repeating it
        $this->assertMatchesRegularExpression('#<button type="button" class="nav-link" aria-haspopup="menu"[^>]*><i class="ti ti-dots" aria-hidden="true"></i>More &amp; co</button>#', $html);
        $this->assertStringNotContainsString('aria-label', $html);
    }

    public function testTheTopMenuEndsWithTheMenuAndHasNoLineBreaks(): void
    {
        $this->becomeUser('Admin');
        $handler = function ($event): void {
            $event->sender->addEntry(new MenuLink(['id' => 'test-entry', 'label' => 'Test', 'url' => '/test-entry', 'icon' => 'home']));
        };
        Event::on(TopMenu::class, TopMenu::EVENT_INIT, $handler);
        try {
            $html = TopMenu::widget();
        } finally {
            Event::off(TopMenu::class, TopMenu::EVENT_INIT, $handler);
        }

        // The icon straight before the label, set above it by the CSS
        $this->assertMatchesRegularExpression('#<li class="nav-item">\s*<a [^>]*class="nav-link"[^>]*href="/test-entry"[^>]*><i class="ti ti-home" aria-hidden="true"></i>Test</a>#', $html);

        $this->assertMatchesRegularExpression('#</li>\s*<li class="nav-item nav-overflow-more dropdown" hidden><button [^>]*class="nav-link"[^>]*><i class="ti ti-menu-2" aria-hidden="true"></i>More</button>#', $html);
        $this->assertStringNotContainsString('<br', $html);
        $this->assertStringNotContainsString('top-menu-', $html);
    }

    public function testASpaceOrProfileMenuIsASectionMenuOnOneLineBelowLg(): void
    {
        $menu = new MoreMenuTestNavigation(['id' => 'test-menu', 'panelTitle' => '<strong>Space</strong> menu']);
        $menu->addEntry(new MenuLink(['label' => 'Stream', 'url' => '/stream', 'isActive' => true, 'sortOrder' => 10]));
        $menu->addEntry(new MenuLink(['label' => 'Members', 'url' => '/members', 'sortOrder' => 20]));
        $html = $menu->run();

        $this->assertMatchesRegularExpression('#<nav id="test-menu" class="card section-menu left-navigation"[^>]* aria-labelledby="test-menu-title">#', $html);
        // The title as text: its markup is not kept, nor shown encoded
        $this->assertStringContainsString('<h2 id="test-menu-title" class="section-menu-title">Space menu</h2>', $html);
        $this->assertStringContainsString('<ul class="nav flex-lg-column nav-section nav-overflow">', $html);
        $this->assertMatchesRegularExpression('#<li class="nav-item">\s*<a[^>]*class="active nav-link"[^>]*href="/stream"[^>]*aria-current="page"#', $html);
        $this->assertMatchesRegularExpression('#href="/members".*?</li>\s*<li class="nav-item nav-overflow-more dropdown" hidden>.*?</li>\s*</ul>\s*</nav>#s', $html);
        $this->assertStringNotContainsString('list-group', $html);
    }

    public function testASectionMenuWithAViewOfItsOwnIsNamedByItsTitle(): void
    {
        // A theme's view may not show the heading: no `aria-labelledby` pointing at nothing
        $menu = new MoreMenuTestNavigation([
            'id' => 'test-menu',
            'panelTitle' => 'Space menu',
            'template' => '@humhub/tests/codeception/unit/widgets/views/more-menu-test-section-menu.php',
        ]);
        $menu->addEntry(new MenuLink(['label' => 'Stream', 'url' => '/stream', 'sortOrder' => 10]));
        $html = $menu->run();

        $this->assertStringContainsString('<nav id="test-menu" class="card section-menu left-navigation" data-menu-id="test-menu" aria-label="Space menu">', $html);
        $this->assertStringNotContainsString('aria-labelledby', $html);
    }
}

/**
 * A concrete left navigation for {@see MoreMenuTest} (the base class is abstract).
 */
class MoreMenuTestNavigation extends LeftNavigation
{
}
