<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components;

use humhub\components\EntityCardAssets;
use humhub\components\View;
use humhub\events\EntityCardAssetsEvent;
use humhub\modules\friendship\assets\FriendshipVueAsset;
use humhub\modules\space\assets\SpaceVueAsset;
use humhub\modules\space\widgets\SpacesBrowser;
use humhub\modules\user\assets\UserVueAsset;
use humhub\modules\user\Module as UserModule;
use humhub\modules\user\widgets\PeopleBrowser;
use ReflectionProperty;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;

/**
 * The entity card hook ({@see EntityCardAssets::register()}) and the core modules hooking in.
 *
 * @since 1.20
 */
class EntityCardAssetsTest extends HumHubDbTestCase
{
    protected $fixtureConfig = ['default'];

    /** @var EntityCardAssetsEvent[] */
    private array $events = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->events = [];
        Event::on(EntityCardAssets::class, EntityCardAssets::EVENT_REGISTER, [$this, 'record']);
    }

    protected function tearDown(): void
    {
        Event::off(EntityCardAssets::class, EntityCardAssets::EVENT_REGISTER, [$this, 'record']);
        parent::tearDown();
    }

    public function record(EntityCardAssetsEvent $event): void
    {
        $this->events[] = $event;
    }

    private function jsConfig(View $view): array
    {
        return (new ReflectionProperty($view, 'jsConfig'))->getValue($view);
    }

    public function testTriggersOncePerViewAndType(): void
    {
        $view = new View();

        EntityCardAssets::register($view, EntityCardAssets::TYPE_USER);
        EntityCardAssets::register($view, EntityCardAssets::TYPE_USER);
        EntityCardAssets::register($view, 'lms.course');

        $this->assertSame(['user', 'lms.course'], array_map(static fn(EntityCardAssetsEvent $event) => $event->type, $this->events));
        $this->assertSame($view, $this->events[0]->view);
        $this->assertTrue($this->events[1]->is('lms.course'));
        $this->assertFalse($this->events[1]->is(EntityCardAssets::TYPE_USER));

        // Another page (view) registers again
        EntityCardAssets::register(new View(), EntityCardAssets::TYPE_USER);
        $this->assertCount(3, $this->events);
    }

    public function testUserCardsLoadTheUserAndFriendshipBundlesAndTheirConfig(): void
    {
        $this->becomeUser('User2');
        $view = new View();

        EntityCardAssets::register($view, EntityCardAssets::TYPE_USER);

        $this->assertArrayHasKey(UserVueAsset::class, $view->assetBundles);
        $this->assertArrayHasKey(FriendshipVueAsset::class, $view->assetBundles);
        $this->assertArrayNotHasKey(SpaceVueAsset::class, $view->assetBundles);
        $config = $this->jsConfig($view)['user.card'];
        $this->assertSame('btn btn-primary', $config['buttons']['friendClass']);
        $this->assertSame('btn btn-ghost', $config['buttons']['friendPendingClass']);
        $this->assertSame('btn btn-light', $config['buttons']['placeholderClass']);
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
        $classes = $module->cardButtonClasses;
        $module->cardButtonClasses['followClass'] = 'btn btn-primary';

        try {
            $config = $module->getCardConfig();
        } finally {
            $module->disableFollow = false;
            $module->cardButtonClasses = $classes;
        }

        $this->assertFalse($config['followEnabled']);
        $this->assertFalse($config['friendshipEnabled']);
        $this->assertSame('btn btn-primary', $config['buttons']['followClass'], 'one source for every user card, the directory\'s included');
        $this->assertSame('btn btn-ghost', $config['buttons']['friendPendingClass'], 'a partial override keeps the other defaults');
        $this->assertCount(8, $config['buttons']);
    }

    public function testSpaceCardsLoadTheSpaceBundleAndTheirConfig(): void
    {
        $this->becomeUser('User2');
        $view = new View();

        EntityCardAssets::register($view, EntityCardAssets::TYPE_SPACE);

        $this->assertArrayHasKey(SpaceVueAsset::class, $view->assetBundles);
        $this->assertArrayNotHasKey(UserVueAsset::class, $view->assetBundles);
        $config = $this->jsConfig($view)['space.card'];
        $this->assertSame('btn btn-primary', $config['buttons']['buttonClass']);
        $this->assertSame(['check', 'clock', 'user'], array_keys($config['icons']));
    }

    public function testTheDirectoriesRegisterTheirCards(): void
    {
        $this->becomeUser('Admin');

        PeopleBrowser::widget();
        SpacesBrowser::widget();

        $this->assertSame(
            [EntityCardAssets::TYPE_USER, EntityCardAssets::TYPE_SPACE],
            array_map(static fn(EntityCardAssetsEvent $event) => $event->type, $this->events),
        );
        $this->assertArrayHasKey('user.card', $this->jsConfig(Yii::$app->view));
        $this->assertArrayHasKey('space.card', $this->jsConfig(Yii::$app->view));
    }
}
