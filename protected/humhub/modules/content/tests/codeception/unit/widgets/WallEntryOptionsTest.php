<?php

declare(strict_types=1);

namespace humhub\modules\content\tests\codeception\unit\widgets;

use humhub\helpers\Html;
use humhub\modules\content\helpers\ContentContainerHelper;
use humhub\modules\content\widgets\DeleteLink;
use humhub\modules\content\widgets\stream\StreamEntryOptions;
use humhub\modules\content\widgets\stream\StreamEntryWidget;
use humhub\modules\content\widgets\stream\WallStreamEntryOptions;
use humhub\modules\content\widgets\WallEntryControls;
use humhub\modules\post\models\Post;
use humhub\modules\post\widgets\WallEntry;
use humhub\widgets\menu\WidgetMenuEntry;
use tests\codeception\_support\HumHubDbTestCase;

class WallEntryOptionsTest extends HumHubDbTestCase
{
    public function testConstructorWithBaseOptions(): void
    {
        $streamOptions = (new StreamEntryOptions())->viewContext('test')
            ->overwriteWidgetClass(WallEntry::class);

        $wallStreamEntryOptions = new StreamEntryOptions($streamOptions);
        $this->assertTrue($wallStreamEntryOptions->isViewContext('test'));
        $this->assertEquals(WallEntry::class, $wallStreamEntryOptions->getStreamEntryWidgetClass());
    }

    public function testDisableControlsEdit(): void
    {
        $this->testDisableControlsItem(
            'Edit',
            (new WallStreamEntryOptions())->disableControlsEntryEdit(),
        );
    }

    public function testDisableControlsDelete(): void
    {
        $this->testDisableControlsItem(
            'Delete',
            (new WallStreamEntryOptions())->disableControlsEntryDelete(),
        );
    }

    public function testDisableControlsTopic(): void
    {
        $this->testDisableControlsItem(
            'Topics',
            (new WallStreamEntryOptions())->disableControlsEntryTopics(),
        );
    }

    public function testDisableControlsPermalink(): void
    {
        $this->testDisableControlsItem(
            'Permalink',
            (new WallStreamEntryOptions())->disableControlsEntryPermalink(),
        );
    }

    public function testDisableControlsSwitchVisibility(): void
    {
        $this->testDisableControlsItem(
            Html::encode('Change to "Public"'),
            (new WallStreamEntryOptions())->disableControlsEntrySwitchVisibility(),
        );
    }

    public function testDisableControlsSwitchNotification(): void
    {
        $this->testDisableControlsItem(
            'Turn on notifications',
            (new WallStreamEntryOptions())->disableControlsEntrySwitchNotification(),
        );
    }

    public function testDisableControlsPin(): void
    {
        $this->testDisableControlsItem(
            'Pin to top',
            (new WallStreamEntryOptions())->disableControlsEntryPin(),
        );
    }

    public function testDisableControlsMove(): void
    {
        $this->testDisableControlsItem(
            'Move content',
            (new WallStreamEntryOptions())->disableControlsEntryMove(),
        );
    }

    public function testDisableControlsArchive(): void
    {
        $this->testDisableControlsItem(
            'Move to archive',
            (new WallStreamEntryOptions())->disableControlsEntryArchive(),
        );
    }

    public function testDisableControlsMenu(): void
    {
        $this->assertWallEntryControlsNotContains('preferences', (new WallStreamEntryOptions())->disableControlsMenu());
    }

    public function testControlsToggleIsGhostIconButton(): void
    {
        $this->assertWallEntryControlsContains('class="nav nav-pills preferences"', new WallStreamEntryOptions());
        $this->assertWallEntryControlsContains('class="btn btn-ghost btn-icon-only"', new WallStreamEntryOptions());
        $this->assertWallEntryControlsContains('ti-dots-vertical', new WallStreamEntryOptions());
        $this->assertWallEntryControlsNotContains('dropdown-toggle', new WallStreamEntryOptions());
    }

    public function testDisableAddonsMenu(): void
    {
        $this->assertWallEntryContains('stream-entry-addons', new WallStreamEntryOptions());
        $this->assertWallEntryNotContains('stream-entry-addons', (new WallStreamEntryOptions())->disableAddons());
    }

    /**
     * The comment addon renders the `<comment-section>` Vue island (see
     * `humhub\modules\comment\widgets\Comments`) - asserting on its mount element
     * instead of the `comment-container` class the pre-island widget used to emit
     * server-side (that class now lives in `CommentSection.vue`'s own template and
     * only ever exists client-side).
     */
    public function testDisableCommentAddonsMenu(): void
    {
        $this->assertWallEntryContains('<comment-section', new WallStreamEntryOptions());
        $this->assertWallEntryNotContains('<comment-section', (new WallStreamEntryOptions())->disableCommentAddon());
    }

    public function testDisableWallEntryLinksAddonsMenu(): void
    {
        $this->assertWallEntryContains('wall-entry-links', new WallStreamEntryOptions());
        $this->assertWallEntryNotContains('wall-entry-links', (new WallStreamEntryOptions())->disableWallEntryLinks());
    }

    public function testSearchStreamDoesNotIncludePin(): void
    {
        $options = (new WallStreamEntryOptions())->viewContext(WallStreamEntryOptions::VIEW_CONTEXT_SEARCH);
        $this->assertWallEntryControlsNotContains('Pin to top', $options);
        $this->assertWallEntryControlsContains('Permalink', $options);
        $this->assertWallEntryControlsContains('Delete', $options);
        $this->assertWallEntryControlsContains('Edit', $options);
        $this->assertWallEntryControlsContains('Move to archive', $options);
        $this->assertWallEntryControlsContains('Move', $options);
        $this->assertWallEntryControlsContains('Turn on notifications', $options);
        $this->assertWallEntryControlsContains(Html::encode('Change to "Public"'), $options);
    }

    private function testDisableControlsItem($searchStr, $renderOptions): void
    {
        $this->becomeUser('admin');

        $model = Post::findOne(['id' => 1]);

        // In order for pin controls to work
        ContentContainerHelper::setCurrent($model->content->container);

        $wallEntry = new WallEntry(['model' => $model]);
        $result = WallEntryControls::widget(['object' => $model, 'wallEntryWidget' => $wallEntry]);
        $this->assertStringContainsString($searchStr, $result);

        $wallEntry = new WallEntry(['model' => $model, 'renderOptions' => $renderOptions]);

        $this->assertStringNotContainsString($searchStr, WallEntryControls::widget([
            'object' => $model,
            'wallEntryWidget' => $wallEntry,
        ]));
    }

    public function testWallEntryIsUsingOwnOptionInstance(): void
    {
        $this->becomeUser('admin');

        $model = Post::findOne(['id' => 1]);

        $renderOptions = new WallStreamEntryOptions();
        $renderOptions->viewContext(StreamEntryOptions::VIEW_CONTEXT_MODAL);
        $renderOptions->disableControlsEntryEdit();

        $wallEntryA = new WallEntry(['model' => $model, 'renderOptions' => $renderOptions]);
        $wallEntryB = new WallEntry(['model' => $model, 'renderOptions' => $renderOptions]);

        $wallEntryA->renderOptions->disableControlsEntryDelete();

        static::assertEquals(StreamEntryOptions::VIEW_CONTEXT_MODAL, $wallEntryA->renderOptions->getViewContext());
        static::assertEquals(StreamEntryOptions::VIEW_CONTEXT_MODAL, $wallEntryB->renderOptions->getViewContext());

        static::assertTrue($wallEntryA->renderOptions->isContextMenuEntryDisabled(new WidgetMenuEntry(['widgetClass' => DeleteLink::class])));
        static::assertFalse($wallEntryB->renderOptions->isContextMenuEntryDisabled(new WidgetMenuEntry(['widgetClass' => DeleteLink::class])));

        $wallEntryB->renderOptions->viewContext(StreamEntryOptions::VIEW_CONTEXT_DASHBOARD);

        static::assertEquals(StreamEntryOptions::VIEW_CONTEXT_MODAL, $wallEntryA->renderOptions->getViewContext());
        static::assertEquals(StreamEntryOptions::VIEW_CONTEXT_DASHBOARD, $wallEntryB->renderOptions->getViewContext());
    }

    private function assertWallEntryControlsContains($searchStr, $renderOptions): void
    {
        $this->becomeUser('admin');

        $model = Post::findOne(['id' => 1]);

        // In order for pin controls to work
        ContentContainerHelper::setCurrent($model->content->container);

        $wallEntry = new WallEntry(['model' => $model, 'renderOptions' => $renderOptions]);

        $this->assertStringContainsString($searchStr, WallEntryControls::widget([
            'object' => $model,
            'wallEntryWidget' => $wallEntry,
        ]));
    }

    private function assertWallEntryControlsNotContains(string $searchStr, $renderOptions): void
    {
        $this->becomeUser('admin');

        $model = Post::findOne(['id' => 1]);

        // In order for pin controls to work
        ContentContainerHelper::setCurrent($model->content->container);

        $wallEntry = new WallEntry(['model' => $model, 'renderOptions' => $renderOptions]);

        $this->assertStringNotContainsString($searchStr, WallEntryControls::widget([
            'object' => $model,
            'wallEntryWidget' => $wallEntry,
        ]));
    }

    private function assertWallEntryNotContains(string $searchStr, $renderOptions): void
    {
        $this->becomeUser('admin');

        $model = Post::findOne(['id' => 1]);

        // In order for pin controls to work
        ContentContainerHelper::setCurrent($model->content->container);

        $this->assertStringNotContainsString($searchStr, StreamEntryWidget::renderStreamEntry($model, $renderOptions));
    }

    private function assertWallEntryContains(string $searchStr, WallStreamEntryOptions $renderOptions): void
    {
        $this->becomeUser('admin');

        $model = Post::findOne(['id' => 1]);

        // In order for pin controls to work
        ContentContainerHelper::setCurrent($model->content->container);

        $this->assertStringContainsString($searchStr, StreamEntryWidget::renderStreamEntry($model, $renderOptions));
    }
}
