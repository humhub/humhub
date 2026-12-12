<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\widgets;

use humhub\widgets\menu\MenuLink;
use humhub\widgets\menu\PillTabs;
use humhub\widgets\PageHeader;
use tests\codeception\_support\HumHubDbTestCase;

/**
 * Link tabs as Bootstrap nav pills.
 *
 * @since 1.20
 */
class PillTabsTest extends HumHubDbTestCase
{
    private function tabs(array $config = []): PillTabs
    {
        $tabs = new PillTabsTestTabs($config);
        $tabs->addEntry(new MenuLink(['id' => 'users', 'label' => 'Users', 'url' => '/users', 'isActive' => true, 'sortOrder' => 10]));
        $tabs->addEntry(new MenuLink(['id' => 'groups', 'label' => 'Groups', 'url' => '/groups', 'sortOrder' => 20]));

        return $tabs;
    }

    public function testRendersANavOfPills(): void
    {
        $html = $this->tabs(['label' => '<strong>People</strong>'])->run();

        $this->assertMatchesRegularExpression('#<nav id="[\w-]+" class="nav-scroller" aria-label="People"[^>]*>#', $html);
        $this->assertStringContainsString('<ul class="nav nav-pills">', $html);
        $this->assertMatchesRegularExpression('#<a[^>]*class="active nav-link"[^>]*href="/users"[^>]*aria-current="page"#', $html);
        $this->assertMatchesRegularExpression('#<a[^>]*class="nav-link"[^>]*href="/groups"#', $html);
        $this->assertDoesNotMatchRegularExpression('#href="/groups"[^>]*aria-current#', $html);
    }

    public function testEndsWithAHiddenMenuForTheTabsThatDoNotFit(): void
    {
        $html = $this->tabs()->run();

        $this->assertMatchesRegularExpression('#<nav [^>]*class="nav-scroller"[^>]* data-ui-tabs[ >]#', $html);
        // The last item of the strip, hidden until `humhub.ui.tabs` moves tabs into it
        $this->assertMatchesRegularExpression('#href="/groups".*?</li>\s*<li class="nav-item nav-pills-more dropdown" hidden>\s*<button [^>]*>.*?</button>\s*<ul class="dropdown-menu dropdown-menu-end"></ul>\s*</li>\s*</ul>#s', $html);
        $this->assertMatchesRegularExpression('#<button type="button" class="nav-link" title="More tabs" aria-label="More tabs" aria-haspopup="menu" aria-expanded="false" data-bs-toggle="dropdown" data-bs-popper-config=\'{"strategy":"fixed"}\'><i class="ti ti-menu-2" aria-hidden="true"></i></button>#', $html);
    }

    public function testShowsADotForWhatWaits(): void
    {
        $tabs = $this->tabs();
        $tabs->addEntry(new MenuLink(['id' => 'approvals', 'label' => 'Approvals & co', 'url' => '/approvals', 'count' => 3, 'sortOrder' => 30]));
        $tabs->addEntry(new MenuLink(['id' => 'none', 'label' => 'None', 'url' => '/none', 'count' => 0, 'sortOrder' => 40]));
        $html = $tabs->run();

        $this->assertMatchesRegularExpression('#href="/approvals"[^>]*>Approvals &amp; co<span class="badge-dot badge-dot-waiting"><span class="visually-hidden"> 3 waiting</span></span></a>#', $html);
        $this->assertMatchesRegularExpression('#href="/none"[^>]*>None</a>#', $html);
    }

    public function testTheSecondaryVariant(): void
    {
        $html = $this->tabs(['variant' => PillTabs::VARIANT_SECONDARY])->run();

        $this->assertStringContainsString('<ul class="nav nav-pills nav-pills-secondary">', $html);
    }

    public function testASingleTabIsNotRenderedUnlessAsked(): void
    {
        $tabs = new PillTabsTestTabs();
        $tabs->addEntry(new MenuLink(['id' => 'users', 'label' => 'Users', 'url' => '/users']));
        $this->assertSame('', $tabs->run());

        $tabs = new PillTabsTestTabs(['renderSingleTab' => true]);
        $tabs->addEntry(new MenuLink(['id' => 'users', 'label' => 'Users', 'url' => '/users']));
        $this->assertStringContainsString('nav-pills', $tabs->run());
    }

    public function testThePageHeaderPutsTheTabsIntoItsBodyLabelledByTheTitle(): void
    {
        $html = (string)PageHeader::title('People')->tabs($this->tabs());

        $this->assertMatchesRegularExpression('#<div class="page-header-body">\s*<nav [^>]*class="nav-scroller" aria-label="People"#', $html);
    }
}

/**
 * A concrete tab menu for {@see PillTabsTest} (the base class is abstract).
 */
class PillTabsTestTabs extends PillTabs
{
}
