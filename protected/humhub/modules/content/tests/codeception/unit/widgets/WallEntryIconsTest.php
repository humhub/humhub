<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\modules\content\tests\codeception\unit\widgets\WallEntryIconsTestIcon;
use humhub\modules\content\widgets\WallEntryIcons;
use humhub\modules\post\models\Post;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;

/**
 * The icons of a wall entry's header line, which modules extend through `EVENT_INIT`.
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

    public function testModuleIconRendersAmongTheIconsOfTheHeaderLine()
    {
        $this->becomeUser('Admin');
        $post = Post::findOne(['id' => 1]);

        Event::on(WallEntryIcons::class, WallEntryIcons::EVENT_INIT, function ($event) {
            /** @var WallEntryIcons $stack */
            $stack = $event->sender;
            $stack->addWidget(WallEntryIconsTestIcon::class, ['object' => $stack->object], ['sortOrder' => 100]);
        });

        $html = $this->renderEntry($post);

        $this->assertMatchesRegularExpression(
            '#<div class="wall-entry-icons">.*<span class="test-module-icon" data-content-id="' . $post->content->id . '"></span>\s*</div>#s',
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
