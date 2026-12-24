<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components\gates;

use humhub\components\gates\GateInitEvent;
use humhub\components\gates\GateManager;
use humhub\components\gates\RequestClass;
use humhub\components\gates\UserGate;
use humhub\components\gates\UserGateInterface;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;
use yii\helpers\Url;

class GateManagerTest extends HumHubDbTestCase
{
    public $fixtureConfig = [
        'default',
    ];

    protected function _after(): void
    {
        Event::off(GateManager::class, GateManager::EVENT_INIT_GATES);
        parent::_after();
    }

    private function createManager(FakeGate ...$gates): GateManager
    {
        $manager = new GateManager();
        foreach ($gates as $gate) {
            $manager->register($gate);
        }
        return $manager;
    }

    public function testGatesAreCollectedViaInitEventAndSorted(): void
    {
        Event::on(GateManager::class, GateManager::EVENT_INIT_GATES, function (GateInitEvent $event): void {
            $event->manager->register(new FakeGate(['id' => 'late', 'sortOrder' => 300]));
            $event->manager->register(new FakeGate(['id' => 'early', 'sortOrder' => 100]));
        });

        $manager = new GateManager();
        // Other modules (e.g. the user module) may register additional gates through the
        // same event, so only assert presence and relative order of the test gates.
        $ids = array_map(fn(\humhub\components\gates\UserGateInterface $gate): string => $gate->getId(), $manager->getGates());

        $this->assertContains('early', $ids);
        $this->assertContains('late', $ids);
        $this->assertLessThan(array_search('late', $ids), array_search('early', $ids));
    }

    public function testDeregisterRemovesGate(): void
    {
        $manager = $this->createManager(
            new FakeGate(['id' => 'a', 'sortOrder' => 100]),
            new FakeGate(['id' => 'b', 'sortOrder' => 200]),
        );

        $manager->deregister('a');

        $ids = array_map(fn(\humhub\components\gates\UserGateInterface $gate): string => $gate->getId(), $manager->getGates());
        $this->assertContains('b', $ids);
        $this->assertNotContains('a', $ids);
    }

    public function testFindOpenGateReturnsFirstOpenApplicableGate(): void
    {
        $manager = $this->createManager(
            new FakeGate(['id' => 'a', 'sortOrder' => 100, 'open' => false]),
            new FakeGate(['id' => 'b', 'sortOrder' => 200, 'open' => true]),
            new FakeGate(['id' => 'c', 'sortOrder' => 300, 'open' => true]),
        );

        $gate = $manager->findOpenGate(RequestClass::FullPage, 'dashboard');

        $this->assertInstanceOf(UserGateInterface::class, $gate);
        $this->assertSame('b', $gate->getId());
    }

    public function testGateDoesNotInterceptItsOwnRoute(): void
    {
        $manager = $this->createManager(
            new FakeGate(['id' => 'b', 'sortOrder' => 200, 'open' => true, 'route' => ['/b/check']]),
            new FakeGate(['id' => 'c', 'sortOrder' => 300, 'open' => true]),
        );

        // The open gate owns the route: no interception, and the later gate 'c' must not
        // intercept it either (funnel ordering).
        $this->assertNull($manager->findOpenGate(RequestClass::FullPage, 'b/check'));

        // Routes are matched by path segment prefix (controller route incl. action id)
        $this->assertNull($manager->findOpenGate(RequestClass::FullPage, 'b/check/index'));

        // But an unrelated route sharing the prefix as substring is not owned
        $gate = $manager->findOpenGate(RequestClass::FullPage, 'b/checkother');
        $this->assertSame('b', $gate?->getId());
    }

    public function testEarlierGateInterceptsLaterGatesRoute(): void
    {
        $manager = $this->createManager(
            new FakeGate(['id' => 'a', 'sortOrder' => 100, 'open' => true, 'route' => ['/a/flow']]),
            new FakeGate(['id' => 'b', 'sortOrder' => 200, 'open' => true, 'route' => ['/b/check']]),
        );

        // The password-style gate 'a' may pull the user away from gate 'b's own page
        $gate = $manager->findOpenGate(RequestClass::FullPage, 'b/check');

        $this->assertSame('a', $gate?->getId());
    }

    public function testAllowedRoutesShieldFromLaterGates(): void
    {
        $manager = $this->createManager(
            new FakeGate([
                'id' => 'b',
                'sortOrder' => 200,
                'open' => true,
                'route' => ['/b/check'],
                'allowedRoutes' => ['user/auth/logout'],
            ]),
            new FakeGate(['id' => 'c', 'sortOrder' => 300, 'open' => true]),
        );

        $this->assertNull($manager->findOpenGate(RequestClass::FullPage, 'user/auth/logout'));
    }

    public function testAppliesToFiltersRequestClass(): void
    {
        $manager = $this->createManager(
            new FakeGate([
                'id' => 'b',
                'sortOrder' => 200,
                'open' => true,
                'applies' => [RequestClass::FullPage],
            ]),
            new FakeGate(['id' => 'c', 'sortOrder' => 300, 'open' => true]),
        );

        // 'b' does not apply to Ajax, so the next open gate 'c' wins
        $gate = $manager->findOpenGate(RequestClass::Ajax, 'dashboard');
        $this->assertSame('c', $gate?->getId());

        // For full page requests 'b' wins
        $gate = $manager->findOpenGate(RequestClass::FullPage, 'dashboard');
        $this->assertSame('b', $gate?->getId());
    }

    public function testAllClosedSnapshotSkipsCacheableGates(): void
    {
        $gate = new FakeGate(['id' => 'b', 'open' => false, 'cacheable' => true]);
        $manager = $this->createManager($gate);

        $this->assertNull($manager->findOpenGate(RequestClass::FullPage, 'dashboard'));
        $this->assertNull($manager->findOpenGate(RequestClass::FullPage, 'dashboard'));

        $this->assertSame(1, $gate->isOpenCalls, 'closed cacheable gate must be evaluated only once');
    }

    public function testNonCacheableGateIsAlwaysEvaluated(): void
    {
        $nonCacheable = new FakeGate(['id' => 'b', 'sortOrder' => 100, 'open' => false, 'cacheable' => false]);
        $cacheable = new FakeGate(['id' => 'c', 'sortOrder' => 200, 'open' => false, 'cacheable' => true]);
        $manager = $this->createManager($nonCacheable, $cacheable);

        $manager->findOpenGate(RequestClass::FullPage, 'dashboard');
        $manager->findOpenGate(RequestClass::FullPage, 'dashboard');

        $this->assertSame(2, $nonCacheable->isOpenCalls, 'non-cacheable gate must be evaluated on every request');
        $this->assertSame(1, $cacheable->isOpenCalls, 'cacheable gate must be covered by the snapshot');
    }

    public function testOpenGatePreventsSnapshot(): void
    {
        $gate = new FakeGate(['id' => 'b', 'open' => true, 'cacheable' => true]);
        $manager = $this->createManager($gate);

        $manager->findOpenGate(RequestClass::FullPage, 'dashboard');
        $manager->findOpenGate(RequestClass::FullPage, 'dashboard');

        $this->assertSame(2, $gate->isOpenCalls, 'open gate must prevent the all-closed snapshot');
    }

    public function testInvalidateForcesReevaluation(): void
    {
        $gate = new FakeGate(['id' => 'b', 'open' => false, 'cacheable' => true]);
        $manager = $this->createManager($gate);

        $manager->findOpenGate(RequestClass::FullPage, 'dashboard');
        $manager->invalidate();
        $manager->findOpenGate(RequestClass::FullPage, 'dashboard');

        $this->assertSame(2, $gate->isOpenCalls, 'invalidate() must discard the all-closed snapshot');
    }

    public function testSnapshotIsBoundToUser(): void
    {
        $gate = new FakeGate(['id' => 'b', 'open' => false, 'cacheable' => true]);
        $manager = $this->createManager($gate);

        $manager->findOpenGate(RequestClass::FullPage, 'dashboard');
        static::becomeUser('User1');
        $manager->findOpenGate(RequestClass::FullPage, 'dashboard');

        $this->assertSame(2, $gate->isOpenCalls, 'identity switch must discard the all-closed snapshot');
    }

    public function testHasOpenGateIgnoresRoutesAndRequestClass(): void
    {
        $manager = $this->createManager(
            new FakeGate(['id' => 'a', 'sortOrder' => 100, 'open' => false]),
            new FakeGate([
                'id' => 'b',
                'sortOrder' => 200,
                'open' => true,
                'route' => ['/b/check'],
                'applies' => [RequestClass::FullPage],
            ]),
        );

        // The gate's own page and a non-matching request class pass findOpenGate(),
        // but the user is still inside the flow
        $this->assertNull($manager->findOpenGate(RequestClass::FullPage, 'b/check'));
        $this->assertNull($manager->findOpenGate(RequestClass::Ajax, 'dashboard'));
        $this->assertTrue($manager->hasOpenGate());

        $manager = $this->createManager(new FakeGate(['id' => 'a', 'open' => false]));
        $this->assertFalse($manager->hasOpenGate());
    }

    public function testHasOpenGateUsesAllClosedSnapshot(): void
    {
        $gate = new FakeGate(['id' => 'b', 'open' => false, 'cacheable' => true]);
        $manager = $this->createManager($gate);

        $manager->findOpenGate(RequestClass::FullPage, 'dashboard'); // writes the snapshot
        $this->assertFalse($manager->hasOpenGate());

        $this->assertSame(1, $gate->isOpenCalls, 'closed cacheable gate must be covered by the snapshot');
    }

    public function testBaseClassDefaults(): void
    {
        $gate = new class extends UserGate {
            public function getId(): string
            {
                return 'defaults';
            }

            public function getSortOrder(): int
            {
                return self::SORT_ONBOARDING;
            }

            public function isOpen(): bool
            {
                return false;
            }

            public function getRoute(): array
            {
                return ['/defaults/flow'];
            }
        };

        $this->assertEquals([], $gate->getAllowedRoutes());
        $this->assertTrue($gate->appliesTo(RequestClass::FullPage));
        $this->assertTrue($gate->appliesTo(RequestClass::Ajax));
        $this->assertFalse($gate->appliesTo(RequestClass::Api));
        $this->assertTrue($gate->isCacheable());
    }

    public function testInfrastructureRoutesAreNeverIntercepted(): void
    {
        Event::on(GateManager::class, GateManager::EVENT_INIT_GATES, function (GateInitEvent $event): void {
            $event->manager->registerInfrastructureRoute('mymodule/css');
        });

        $manager = $this->createManager(
            new FakeGate(['id' => 'a', 'sortOrder' => 100, 'open' => true]),
        );

        // Core default, collected routes and their sub-routes are infrastructure...
        $this->assertTrue($manager->isInfrastructureRoute('i18n/translations'));
        $this->assertTrue($manager->isInfrastructureRoute('pwa/manifest'));
        $this->assertTrue($manager->isInfrastructureRoute('mymodule/css'));
        $this->assertTrue($manager->isInfrastructureRoute('mymodule/css/index'));
        $this->assertTrue($manager->isInfrastructureRoute('/mymodule/css/'));
        // ...but a route merely sharing the prefix as substring is not
        $this->assertFalse($manager->isInfrastructureRoute('mymodule/cssother'));
        $this->assertFalse($manager->isInfrastructureRoute('dashboard'));

        // An open gate does not intercept an infrastructure route, whatever the request class
        $this->assertNull($manager->findOpenGate(RequestClass::FullPage, 'mymodule/css/index'));
        $this->assertNull($manager->findOpenGate(RequestClass::Ajax, 'i18n/translations'));
        $this->assertNull($manager->findOpenGate(RequestClass::FullPage, 'pwa/manifest'));
        $this->assertSame('a', $manager->findOpenGate(RequestClass::FullPage, 'dashboard')?->getId());
    }

    public function testLoginVerificationGatesAreSkippedInIssuedCredentialSessions(): void
    {
        $manager = $this->createManager(
            new FakeLoginVerificationGate(['id' => 'twofa', 'sortOrder' => 100, 'open' => true]),
            new FakeGate(['id' => 'legal', 'sortOrder' => 200, 'open' => true]),
        );

        Yii::$app->session->set(GateManager::SESSION_KEY_ISSUED_CREDENTIAL, true);
        try {
            $this->assertSame('legal', $manager->findOpenGate(RequestClass::FullPage, 'dashboard')?->getId());
        } finally {
            Yii::$app->session->remove(GateManager::SESSION_KEY_ISSUED_CREDENTIAL);
        }
    }

    public function testLoginVerificationGatesApplyInRegularSessions(): void
    {
        $manager = $this->createManager(
            new FakeLoginVerificationGate(['id' => 'twofa', 'sortOrder' => 100, 'open' => true]),
        );

        $this->assertSame('twofa', $manager->findOpenGate(RequestClass::FullPage, 'dashboard')?->getId());
    }

    public function testHasOpenGateIgnoresSkippedGates(): void
    {
        $twofa = new FakeLoginVerificationGate(['id' => 'twofa', 'open' => true, 'cacheable' => false]);
        $manager = $this->createManager($twofa);

        Yii::$app->session->set(GateManager::SESSION_KEY_ISSUED_CREDENTIAL, true);
        try {
            $this->assertFalse($manager->hasOpenGate());
            $this->assertSame(0, $twofa->isOpenCalls, 'a skipped gate is not evaluated');
        } finally {
            Yii::$app->session->remove(GateManager::SESSION_KEY_ISSUED_CREDENTIAL);
        }
    }

    public function testIssuedCredentialSnapshotIsNotValidForRegularSession(): void
    {
        $manager = $this->createManager(
            new FakeLoginVerificationGate(['id' => 'twofa', 'sortOrder' => 100, 'open' => true]),
            new FakeGate(['id' => 'legal', 'sortOrder' => 200, 'open' => false]),
        );

        Yii::$app->session->set(GateManager::SESSION_KEY_ISSUED_CREDENTIAL, true);
        try {
            $this->assertNull($manager->findOpenGate(RequestClass::FullPage, 'dashboard'));
            Yii::$app->session->remove(GateManager::SESSION_KEY_ISSUED_CREDENTIAL);
            $this->assertSame('twofa', $manager->findOpenGate(RequestClass::FullPage, 'dashboard')?->getId());
        } finally {
            Yii::$app->session->remove(GateManager::SESSION_KEY_ISSUED_CREDENTIAL);
        }
    }

    public function testIsGateRouteMatchesOnlyOwnFlowRoutes(): void
    {
        $manager = $this->createManager(
            new FakeGate(['id' => 'a', 'route' => ['/mygate/check'], 'allowedRoutes' => ['user/auth']]),
        );

        $this->assertTrue($manager->isGateRoute('mygate/check'));
        $this->assertTrue($manager->isGateRoute('/mygate/check/'));
        $this->assertTrue($manager->isGateRoute('mygate/check/index'));
        $this->assertFalse($manager->isGateRoute('mygate/checkother'));
        $this->assertFalse($manager->isGateRoute('dashboard'));
        // Allowed routes are exemptions, not gate pages
        $this->assertFalse($manager->isGateRoute('user/auth/logout'));
    }

    public function testIsGateUrlResolvesUrlsToRoutes(): void
    {
        $manager = $this->createManager(
            new FakeGate(['id' => 'a', 'route' => ['/mygate/check']]),
        );

        $this->assertTrue($manager->isGateUrl(Url::to(['/mygate/check'])));
        $this->assertTrue($manager->isGateUrl(Url::to(['/mygate/check', 'foo' => 'bar'])));
        $this->assertTrue($manager->isGateUrl(Url::to(['/mygate/check'], true)));
        $this->assertTrue($manager->isGateUrl('/index.php?r=mygate%2Fcheck'));
        $this->assertTrue($manager->isGateUrl(['/mygate/check']));

        $this->assertFalse($manager->isGateUrl(Url::to(['/dashboard/dashboard'])));
        $this->assertFalse($manager->isGateUrl(Url::to(['/dashboard/dashboard', 'next' => '/mygate/check'])));
        $this->assertFalse($manager->isGateUrl('https://other.example.com/mygate/check'));
        $this->assertFalse($manager->isGateUrl(''));
        $this->assertFalse($manager->isGateUrl(null));
    }
}
