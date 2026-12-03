<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components;

use humhub\components\View;
use humhub\components\VueExtensions;
use humhub\events\VueExtensionsEvent;
use humhub\modules\comment\widgets\Comments;
use humhub\modules\friendship\assets\FriendshipVueAsset;
use humhub\modules\post\models\Post;
use humhub\modules\space\assets\SpaceVueAsset;
use humhub\modules\space\widgets\SpacesBrowser;
use humhub\modules\user\assets\UserVueAsset;
use humhub\modules\user\Module as UserModule;
use humhub\modules\user\widgets\PeopleBrowser;
use humhub\widgets\LayoutAddons;
use ReflectionProperty;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;

/**
 * The hook for what extends a page area's Vue islands ({@see VueExtensions::register()}) and the
 * core modules hooking in.
 *
 * @since 1.20
 */
class VueExtensionsTest extends HumHubDbTestCase
{
    protected $fixtureConfig = ['default'];

    /** @var VueExtensionsEvent[] */
    private array $events = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->events = [];
        Event::on(VueExtensions::class, VueExtensions::EVENT_REGISTER, [$this, 'record']);
    }

    protected function tearDown(): void
    {
        Event::off(VueExtensions::class, VueExtensions::EVENT_REGISTER, [$this, 'record']);
        parent::tearDown();
    }

    public function record(VueExtensionsEvent $event): void
    {
        $this->events[] = $event;
    }

    private function jsConfig(View $view): array
    {
        return (new ReflectionProperty($view, 'jsConfig'))->getValue($view);
    }

    public function testTriggersOncePerViewAndArea(): void
    {
        $view = new View();

        VueExtensions::register($view, VueExtensions::USER_CARD);
        VueExtensions::register($view, VueExtensions::USER_CARD);
        VueExtensions::register($view, 'lms.course');

        $this->assertSame(['user.card', 'lms.course'], array_map(static fn(VueExtensionsEvent $event) => $event->area, $this->events));
        $this->assertSame($view, $this->events[0]->view);
        $this->assertTrue($this->events[1]->is('lms.course'));
        $this->assertFalse($this->events[1]->is(VueExtensions::USER_CARD));

        // Another page (view) registers again
        VueExtensions::register(new View(), VueExtensions::USER_CARD);
        $this->assertCount(3, $this->events);
    }

    public function testUserCardsLoadTheUserAndFriendshipBundlesAndTheirConfig(): void
    {
        $this->becomeUser('User2');
        $view = new View();

        VueExtensions::register($view, VueExtensions::USER_CARD);

        $this->assertArrayHasKey(UserVueAsset::class, $view->assetBundles);
        $this->assertArrayHasKey(FriendshipVueAsset::class, $view->assetBundles);
        $this->assertArrayNotHasKey(SpaceVueAsset::class, $view->assetBundles);
        $config = $this->jsConfig($view)['user.card'];
        $this->assertSame(['icons', 'followEnabled', 'friendshipEnabled'], array_keys($config));
        $this->assertStringContainsString('ti-check', $config['icons']['check']);
        $this->assertSame(['check', 'plus', 'clock', 'hourglass', 'times'], array_keys($config['icons']));
        $this->assertTrue($config['followEnabled']);
        $this->assertIsBool($config['friendshipEnabled']);
    }

    public function testUserCardConfigFollowsTheModules(): void
    {
        $this->becomeUser('User2');
        Yii::$app->getModule('friendship')->settings->set('enable', 0);
        /** @var UserModule $module */
        $module = Yii::$app->getModule('user');
        $module->disableFollow = true;

        try {
            $config = $module->getCardConfig();
        } finally {
            $module->disableFollow = false;
        }

        $this->assertFalse($config['followEnabled']);
        $this->assertFalse($config['friendshipEnabled']);
    }

    public function testSpaceCardsLoadTheSpaceBundleAndTheirConfig(): void
    {
        $this->becomeUser('User2');
        $view = new View();

        VueExtensions::register($view, VueExtensions::SPACE_CARD);

        $this->assertArrayHasKey(SpaceVueAsset::class, $view->assetBundles);
        $this->assertArrayNotHasKey(UserVueAsset::class, $view->assetBundles);
        $config = $this->jsConfig($view)['space.card'];
        $this->assertSame(['icons'], array_keys($config));
        $this->assertSame(['check', 'clock', 'user'], array_keys($config['icons']));
    }

    public function testTheDirectoriesRegisterTheirCards(): void
    {
        $this->becomeUser('Admin');

        PeopleBrowser::widget();
        SpacesBrowser::widget();

        $this->assertSame(
            [VueExtensions::USER_CARD, VueExtensions::SPACE_CARD],
            array_map(static fn(VueExtensionsEvent $event) => $event->area, $this->events),
        );
        $this->assertArrayHasKey('user.card', $this->jsConfig(Yii::$app->view));
        $this->assertArrayHasKey('space.card', $this->jsConfig(Yii::$app->view));
    }

    public function testCommentsRegisterTheirArea(): void
    {
        $this->becomeUser('User2');

        Comments::widget(['content' => Post::findOne(['id' => 1])->content]);

        $this->assertSame(
            [VueExtensions::COMMENT],
            array_map(static fn(VueExtensionsEvent $event) => $event->area, $this->events),
        );
    }

    public function testEveryPageRegistersThePageArea(): void
    {
        $this->becomeUser('User2');

        // Registered while the stack is built (init), before any of its widgets renders
        new LayoutAddons();

        $this->assertContains(VueExtensions::PAGE, array_map(static fn(VueExtensionsEvent $event) => $event->area, $this->events));
    }
}
