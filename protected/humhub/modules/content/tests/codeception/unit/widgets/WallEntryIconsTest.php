<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\modules\content\tests\codeception\unit\widgets\WallEntryIconsTestIcon;
use humhub\modules\content\widgets\HiddenIcon;
use humhub\modules\content\widgets\LockCommentsIcon;
use humhub\modules\content\widgets\UpdatedIcon;
use humhub\modules\content\widgets\VisibilityIcon;
use humhub\modules\content\widgets\WallEntryIcons;
use humhub\modules\post\models\Post;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;

/**
 * The icons of a wall entry's header line: core's own and those modules add or remove through `EVENT_INIT`.
 */
class WallEntryIconsTest extends HumHubDbTestCase
{
    protected function tearDown(): void
    {
        Event::off(WallEntryIcons::class, WallEntryIcons::EVENT_INIT);
        parent::tearDown();
    }

    private function renderEntry(Post $post): string
    {
        return Yii::createObject(['class' => $post->wallEntryClass, 'model' => $post])->run();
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
        Event::on(WallEntryIcons::class, WallEntryIcons::EVENT_INIT, function ($event) use ($sortOrder) {
            /** @var WallEntryIcons $stack */
            $stack = $event->sender;
            $stack->addWidget(WallEntryIconsTestIcon::class, ['object' => $stack->object], ['sortOrder' => $sortOrder]);
        });
    }

    public function testCoreIconsRenderInTheirOrder()
    {
        $post = $this->postWithAllIcons();

        $icons = array_map(fn($icon) => trim((string) $icon), [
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

    public function testCoreIconsWithoutTheirStateAreLeftOut()
    {
        $this->becomeUser('Admin');
        $post = Post::findOne(['id' => 1]);

        $this->assertSame(
            '<div class="wall-entry-icons">' . trim((string) VisibilityIcon::getByModel($post)) . '</div>',
            WallEntryIcons::widget(['object' => $post]),
        );
    }

    public function testModuleIconSortsBetweenCoreIcons()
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

    public function testModuleRemovesACoreIcon()
    {
        $post = $this->postWithAllIcons();
        Event::on(WallEntryIcons::class, WallEntryIcons::EVENT_INIT, function ($event) {
            $event->sender->removeWidget(HiddenIcon::class);
        });

        $html = WallEntryIcons::widget(['object' => $post]);

        $this->assertStringNotContainsString(trim((string) HiddenIcon::getByModel($post)), $html);
        $this->assertStringContainsString(trim((string) LockCommentsIcon::getByModel($post)), $html);
    }

    public function testModuleIconRendersAmongTheIconsOfTheHeaderLine()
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

    public function testWithoutModuleIconsTheHeaderLineIsUnchanged()
    {
        $this->becomeUser('Admin');

        $html = $this->renderEntry(Post::findOne(['id' => 1]));

        $this->assertStringContainsString('<div class="wall-entry-icons">', $html);
        $this->assertStringNotContainsString('test-module-icon', $html);
    }
}
