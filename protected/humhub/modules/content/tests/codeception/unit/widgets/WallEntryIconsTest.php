<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\modules\content\helpers\ContentContainerHelper;
use humhub\modules\content\tests\codeception\unit\widgets\WallEntryIconsTestIcon;
use humhub\modules\content\widgets\HiddenIcon;
use humhub\modules\content\widgets\LockCommentsIcon;
use humhub\modules\content\widgets\stream\WallStreamEntryOptions;
use humhub\modules\content\widgets\UpdatedIcon;
use humhub\modules\content\widgets\VisibilityIcon;
use humhub\modules\content\widgets\WallEntryIcons;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;

/**
 * The icons of a wall entry's header line: core's own and those modules add or remove through `EVENT_INIT`.
 */
class WallEntryIconsTest extends HumHubDbTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // The current container is static and outlives a test; with it, the header line leaves out its own container
        ContentContainerHelper::setCurrent();
    }

    protected function tearDown(): void
    {
        Event::off(WallEntryIcons::class, WallEntryIcons::EVENT_INIT);
        parent::tearDown();
    }

    private function renderEntry(Post $post, ?WallStreamEntryOptions $renderOptions = null): string
    {
        return Yii::createObject(['class' => $post->wallEntryClass, 'model' => $post, 'renderOptions' => $renderOptions])->run();
    }

    /**
     * The content of the header line (`.wall-entry-meta`) of a rendered entry.
     */
    private function metaLine(string $html): string
    {
        $this->assertSame(1, preg_match('#<div class="h5 wall-entry-meta">(.*?)</div>\s*</div>#s', $html, $matches));

        return trim($matches[1]);
    }

    /**
     * A post that shows all four core icons: updated, visibility, hidden and comments locked.
     */
    private function postWithAllIcons(): Post
    {
        $this->becomeUser('Admin');
        $post = Post::findOne(['id' => 1]);
        $post->content->updated_at = '2026-01-02 10:00:00';
        $post->content->hidden = 1;
        $post->content->locked_comments = 1;

        return $post;
    }

    private function addModuleIcon(int $sortOrder): void
    {
        Event::on(WallEntryIcons::class, WallEntryIcons::EVENT_INIT, function ($event) use ($sortOrder): void {
            /** @var WallEntryIcons $stack */
            $stack = $event->sender;
            $stack->addWidget(WallEntryIconsTestIcon::class, ['object' => $stack->object], ['sortOrder' => $sortOrder]);
        });
    }

    public function testCoreIconsRenderInTheirOrder(): void
    {
        $post = $this->postWithAllIcons();

        $icons = array_map(fn(\humhub\widgets\Icon|string $icon): string => trim((string) $icon), [
            UpdatedIcon::getByDated($post->content->updated_at),
            VisibilityIcon::getByModel($post),
            HiddenIcon::getByModel($post),
            LockCommentsIcon::getByModel($post),
        ]);

        $this->assertSame(
            '<div class="wall-entry-icons">' . implode(' ', $icons) . '</div>',
            WallEntryIcons::widget(['object' => $post]),
        );
    }

    public function testCoreIconsWithoutTheirStateAreLeftOut(): void
    {
        $this->becomeUser('Admin');
        $post = Post::findOne(['id' => 1]);

        $this->assertSame(
            '<div class="wall-entry-icons">' . trim((string) VisibilityIcon::getByModel($post)) . '</div>',
            WallEntryIcons::widget(['object' => $post]),
        );
    }

    public function testModuleIconSortsBetweenCoreIcons(): void
    {
        $post = $this->postWithAllIcons();
        $this->addModuleIcon(150);

        $html = WallEntryIcons::widget(['object' => $post]);

        $updated = strpos($html, trim((string) UpdatedIcon::getByDated($post->content->updated_at)));
        $module = strpos($html, '<span class="test-module-icon"');
        $visibility = strpos($html, trim((string) VisibilityIcon::getByModel($post)));

        $this->assertNotFalse($updated);
        $this->assertGreaterThan($updated, $module);
        $this->assertGreaterThan($module, $visibility);
    }

    public function testModuleRemovesACoreIcon(): void
    {
        $post = $this->postWithAllIcons();
        Event::on(WallEntryIcons::class, WallEntryIcons::EVENT_INIT, function ($event): void {
            $event->sender->removeWidget(HiddenIcon::class);
        });

        $html = WallEntryIcons::widget(['object' => $post]);

        $this->assertStringNotContainsString(trim((string) HiddenIcon::getByModel($post)), $html);
        $this->assertStringContainsString(trim(LockCommentsIcon::getByModel($post)), $html);
    }

    public function testWithoutAnyIconTheHeaderLineEndsWithoutASeparator(): void
    {
        $this->becomeUser('Admin');
        $post = Post::findOne(['id' => 1]);
        Event::on(WallEntryIcons::class, WallEntryIcons::EVENT_INIT, function ($event): void {
            $event->sender->removeWidget(VisibilityIcon::class);
        });

        $this->assertSame('', WallEntryIcons::widget(['object' => $post]));

        $html = $this->renderEntry($post);

        $this->assertStringNotContainsString('wall-entry-icons', $html);
        // Nothing follows the link of the date in the header line: no separator without an item after it
        $this->assertMatchesRegularExpression('#</time>\s*</a>\s*</div>#', $html);
    }

    public function testSeparatorsOfTheHeaderLineAreHiddenFromAssistiveTechnology(): void
    {
        $this->becomeUser('Admin');

        $html = $this->renderEntry(Post::findOne(['id' => 1]));

        $this->assertMatchesRegularExpression(
            '#</a>\s*<span aria-hidden="true">&middot;</span>\s*<div class="wall-entry-icons">#',
            $html,
        );
        $this->assertSame(substr_count($html, '&middot;'), substr_count($html, '<span aria-hidden="true">&middot;</span>'));
    }

    public function testHeaderLineOfAnEntryOnAnotherUsersProfileStartsWithTheDate(): void
    {
        $this->becomeUser('Admin');
        $post = Post::findOne(['id' => 1]);
        $profile = User::findOne(['id' => 2]);
        $this->assertFalse($profile->is($post->content->createdBy));
        $post->content->setContainer($profile);

        $renderOptions = new WallStreamEntryOptions();
        // The profile is to be named, but not in the title, and the header line names no author: nothing before the date
        $this->assertTrue($renderOptions->isShowContainerInformationInSubTitle($post));
        $this->assertFalse($renderOptions->isShowAuthorInformationInSubHeadLine($post));

        $line = $this->metaLine($this->renderEntry($post, $renderOptions));

        $this->assertStringStartsWith('<a href=', $line);
        $this->assertStringNotContainsString('wall-entry-container-link', $line);
        $this->assertSame(1, substr_count($line, '&middot;'));
    }

    public function testHeaderLineWithAuthorDateAndIconsHasTwoSeparators(): void
    {
        $this->becomeUser('Admin');
        $post = Post::findOne(['id' => 1]);
        $post->content->setContainer(Space::findOne(['id' => 1]));

        $line = $this->metaLine($this->renderEntry($post, (new WallStreamEntryOptions())->enableSubHeadlineAuthor()));

        $separator = '\s*<span aria-hidden="true">&middot;</span>\s*';
        $this->assertMatchesRegularExpression(
            '#^<a class="wall-entry-container-link link-accent"[^>]*>[^<]+</a>\s*<i [^>]*></i>\s*<a class="wall-entry-container-link link-accent"[^>]*>[^<]+</a>'
            . $separator . '<a href="[^"]+"><time.*</time>\s*</a>'
            . $separator . '<div class="wall-entry-icons">.+$#s',
            $line,
        );
        $this->assertSame(2, substr_count($line, '&middot;'));
    }

    public function testModuleIconRendersAmongTheIconsOfTheHeaderLine(): void
    {
        $this->becomeUser('Admin');
        $post = Post::findOne(['id' => 1]);
        $this->addModuleIcon(500);

        $html = $this->renderEntry($post);

        $this->assertMatchesRegularExpression(
            '#<div class="wall-entry-icons">.*<span class="test-module-icon" data-content-id="' . $post->content->id . '"></span></div>#s',
            $html,
        );
    }

    public function testWithoutModuleIconsTheHeaderLineIsUnchanged(): void
    {
        $this->becomeUser('Admin');

        $html = $this->renderEntry(Post::findOne(['id' => 1]));

        $this->assertStringContainsString('<div class="wall-entry-icons">', $html);
        $this->assertStringNotContainsString('test-module-icon', $html);
    }
}
