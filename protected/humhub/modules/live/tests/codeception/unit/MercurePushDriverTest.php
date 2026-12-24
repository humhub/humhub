<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\live;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use humhub\modules\content\models\Content;
use humhub\modules\live\driver\MercurePushDriver;
use humhub\modules\live\Module;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\helpers\Url;
use yii\log\Logger;

class MercurePushDriverTest extends HumHubDbTestCase
{
    private const JWT_KEYS = [
        'jwtKeyPublisher' => 'test-publisher-key-0123456789abcdef',
        'jwtKeySubscriber' => 'test-subscriber-key-0123456789abcdef',
    ];

    public function testInternalHubUrlFallsBackToHubUrl(): void
    {
        $driver = new MercurePushDriver(array_merge(self::JWT_KEYS, [
            'hubUrl' => 'https://social.example.com/.well-known/mercure',
        ]));

        // Browser (subscribe) uses the public hub URL ...
        static::assertSame('https://social.example.com/.well-known/mercure', $driver->hubUrl);
        static::assertEquals('https://social.example.com/.well-known/mercure', $driver->getJsConfig()['options']['url']);
        // ... and, with no internal URL configured, the server publishes to the same URL (legacy behaviour).
        static::assertSame('https://social.example.com/.well-known/mercure', $driver->internalHubUrl);
    }

    public function testInternalHubUrlSplitsPublishFromSubscribe(): void
    {
        $driver = new MercurePushDriver(array_merge(self::JWT_KEYS, [
            'hubUrl' => 'https://social.example.com/.well-known/mercure',
            'internalHubUrl' => 'http://localhost/.well-known/mercure',
        ]));

        // Server publishes over loopback ...
        static::assertSame('http://localhost/.well-known/mercure', $driver->internalHubUrl);
        // ... while the browser keeps subscribing via the public address.
        static::assertSame('https://social.example.com/.well-known/mercure', $driver->hubUrl);
        static::assertEquals('https://social.example.com/.well-known/mercure', $driver->getJsConfig()['options']['url']);
    }

    public function testHubUrlDefaultsToPublicSiteAddress(): void
    {
        $driver = new MercurePushDriver(self::JWT_KEYS);

        $expected = Url::to('/.well-known/mercure', true);
        static::assertEquals($expected, $driver->hubUrl);
        static::assertEquals($expected, $driver->internalHubUrl);
    }
    public function testMercureOneTokensScopeSubscriberAndUsePublicAudience(): void
    {
        $driver = new class (array_merge(self::JWT_KEYS, [
            'hubUrl' => 'https://social.example.com/.well-known/mercure',
            'internalHubUrl' => 'http://localhost/.well-known/mercure',
        ])) extends MercurePushDriver {
            protected function getTopics(): array
            {
                return ['/humhub/live/0-42', '/humhub/live/1-42'];
            }

            public function getPublisherToken(): string
            {
                return $this->hub->getProvider()->getJwt();
            }
        };

        $previousIdentity = Yii::$app->user->getIdentity();
        Yii::$app->user->setIdentity(new class (['id' => 42, 'guid' => 'test-user-guid']) extends User {
            public function mustChangePassword(): bool
            {
                return false;
            }
        });
        try {
            $header = new \stdClass();
            $subscriber = JWT::decode($driver->getSubscriberToken(), new Key(self::JWT_KEYS['jwtKeySubscriber'], 'HS256'), $header);
        } finally {
            Yii::$app->user->setIdentity($previousIdentity);
        }

        static::assertSame('at+jwt', $header->typ);
        static::assertSame('https://social.example.com', $subscriber->iss);
        static::assertSame('test-user-guid', $subscriber->sub);
        static::assertGreaterThan(time(), $subscriber->exp);
        static::assertSame(['subscribe'], $subscriber->authorization_details[0]->actions);
        static::assertSame(['/humhub/live/0-42', '/humhub/live/1-42'], array_column($subscriber->authorization_details[0]->topics, 'match'));

        $publisher = JWT::decode($driver->getPublisherToken(), new Key(self::JWT_KEYS['jwtKeyPublisher'], 'HS256'));
        static::assertSame(['https://social.example.com/.well-known/mercure'], (array)$publisher->aud);
        static::assertSame($publisher->aud, $subscriber->aud);
        static::assertSame(['publish'], $publisher->authorization_details[0]->actions);
        static::assertSame('*', $publisher->authorization_details[0]->topics[0]->match);
    }

    public function testNumericProtocolVersionFromEnvironmentIsNormalized(): void
    {
        $driver = new MercurePushDriver(array_merge(self::JWT_KEYS, [
            'hubUrl' => 'https://social.example.com/.well-known/mercure',
            'protocolVersion' => json_decode('1.0', true, 512, JSON_THROW_ON_ERROR),
        ]));

        static::assertSame('1.0', $driver->getJsConfig()['options']['protocolVersion']);
    }

    public function testExactTopicsAreKeptUntilMatcherLimitIsExceeded(): void
    {
        $ownerId = 400001;
        $memberIds = range(300001, 300048);
        $legitimation = [
            Content::VISIBILITY_PUBLIC => [200001, $memberIds[0], $ownerId, 200001],
            Content::VISIBILITY_PRIVATE => array_merge($memberIds, [$ownerId, $memberIds[0]]),
            Content::VISIBILITY_OWNER => [$ownerId],
        ];

        [$exact, $legacy] = $this->getSubscriberClaims($legitimation, $ownerId);
        $exactTopics = array_column($exact->authorization_details[0]->topics, 'match');
        static::assertCount(100, $exactTopics);
        static::assertSame($exactTopics, $legacy->mercure->subscribe);
        static::assertSame([], array_filter($exact->authorization_details[0]->topics, fn($topic): bool => isset($topic->match_type)));

        $legitimation[Content::VISIBILITY_PUBLIC][] = 200002;
        [$grouped, $legacy] = $this->getSubscriberClaims($legitimation, $ownerId);
        [$fallback, $expanded, $lengths] = $this->expandTopics($grouped->authorization_details[0]->topics);
        static::assertCount(101, $legacy->mercure->subscribe);
        static::assertCount(2, $lengths);
        static::assertEqualsCanonicalizing($legacy->mercure->subscribe, array_merge($fallback, $expanded));
    }

    public function testGroupedSubscriberTopicsRespectPatternBudgetsAndPriorities(): void
    {
        $ownerId = 400001;
        [$grouped, $legacy] = $this->getSubscriberClaims([
            Content::VISIBILITY_PUBLIC => range(200001, 200020),
            Content::VISIBILITY_PRIVATE => range(300001, 303000),
            Content::VISIBILITY_OWNER => [$ownerId],
        ], $ownerId);

        $allTopics = ['/humhub/live/2-400001', '/humhub/live/1-400001', '/humhub/live/0-400001'];
        foreach (range(300001, 303000) as $id) {
            $allTopics[] = '/humhub/live/1-' . $id;
            $allTopics[] = '/humhub/live/0-' . $id;
        }
        foreach (range(200001, 200020) as $id) {
            $allTopics[] = '/humhub/live/1-' . $id;
        }
        static::assertCount(1000, $legacy->mercure->subscribe);
        static::assertSame(array_slice($allTopics, 0, 1000), $legacy->mercure->subscribe);
        $matchers = $grouped->authorization_details[0]->topics;
        static::assertCount(100, $matchers);
        [$fallbackTopics, $expandedTopics, $patternLengths] = $this->expandTopics($matchers);
        static::assertGreaterThanOrEqual(2, count($patternLengths));
        static::assertLessThan(4096, max($patternLengths));
        static::assertLessThanOrEqual(8192, array_sum($patternLengths));
        static::assertContains('/humhub/live/2-400001', $fallbackTopics);
        static::assertNotContains('/humhub/live/0-303000', $fallbackTopics);
        static::assertNotContains('/humhub/live/1-200001', $expandedTopics);
        $retainedTopics = array_merge($fallbackTopics, $expandedTopics);
        static::assertLessThan(count($allTopics), count($retainedTopics));
        static::assertGreaterThan(100, count($retainedTopics));
        static::assertEqualsCanonicalizing(array_slice($allTopics, 0, count($retainedTopics)), $retainedTopics);
    }

    public function testOmittedTopicWarningsAreLimitedPerUser(): void
    {
        $previousLogger = Yii::getLogger();
        Yii::setLogger(new Logger(['flushInterval' => 0]));
        $category = MercurePushDriver::class . '::warnAboutOmittedTopics';
        $countWarnings = static fn(): int => count(array_filter(
            Yii::getLogger()->messages,
            static fn(array $message): bool => $message[2] === $category,
        ));
        $initialCount = $countWarnings();
        $ownerIds = [500001, 500002];

        try {
            foreach ($ownerIds as $index => $ownerId) {
                Yii::$app->cache->delete([MercurePushDriver::class, 'omittedTopics', $ownerId]);
                $legitimation = [
                    Content::VISIBILITY_OWNER => [$ownerId],
                    Content::VISIBILITY_PRIVATE => range(300001, 303000),
                    Content::VISIBILITY_PUBLIC => [],
                ];
                $this->getSubscriberClaims($legitimation, $ownerId);
                $this->getSubscriberClaims($legitimation, $ownerId);
                static::assertSame($initialCount + $index + 1, $countWarnings());
            }

            // Once the cache entry expires, a new warning can be logged.
            Yii::$app->cache->delete([MercurePushDriver::class, 'omittedTopics', $ownerId]);
            $this->getSubscriberClaims($legitimation, $ownerId);
            static::assertSame($initialCount + 3, $countWarnings());
        } finally {
            Yii::setLogger($previousLogger);
            foreach ($ownerIds as $ownerId) {
                Yii::$app->cache->delete([MercurePushDriver::class, 'omittedTopics', $ownerId]);
            }
        }
    }

    private function getSubscriberClaims(array $legitimation, int $ownerId): array
    {
        $driverConfig = self::JWT_KEYS + ['hubUrl' => 'https://social.example.com/.well-known/mercure'];
        $previousIdentity = Yii::$app->user->getIdentity();
        $cacheKey = Module::$legitimateCachePrefix . $ownerId;
        Yii::$app->cache->set($cacheKey, $legitimation);
        Yii::$app->user->setIdentity(new class (['id' => $ownerId, 'guid' => 'test-user-guid']) extends User {
            public function mustChangePassword(): bool
            {
                return false;
            }
        });

        try {
            $key = new Key(self::JWT_KEYS['jwtKeySubscriber'], 'HS256');
            $grouped = JWT::decode((new MercurePushDriver($driverConfig))->getSubscriberToken(), $key);
            $legacy = JWT::decode((new MercurePushDriver($driverConfig + [
                'protocolVersion' => '0.x',
            ]))->getSubscriberToken(), $key);
        } finally {
            Yii::$app->user->setIdentity($previousIdentity);
            Yii::$app->cache->delete($cacheKey);
        }

        return [$grouped, $legacy];
    }

    private function expandTopics(array $matchers): array
    {
        $expandedTopics = [];
        $fallbackTopics = [];
        $patternLengths = [];
        foreach ($matchers as $topic) {
            if (($topic->match_type ?? 'exact') === 'exact') {
                $fallbackTopics[] = $topic->match;
                continue;
            }

            static::assertSame('urlpattern', $topic->match_type);
            static::assertSame(1, preg_match('~^/humhub/live/(1|:visibility\(1\|0\))-:id\(([0-9]+(?:\|[0-9]+)*)\)$~D', $topic->match, $matches));
            $patternLengths[] = strlen($topic->match);
            foreach (explode('|', $matches[2]) as $id) {
                $expandedTopics[] = '/humhub/live/1-' . $id;
                if ($matches[1] !== '1') {
                    $expandedTopics[] = '/humhub/live/0-' . $id;
                }
            }
        }

        return [$fallbackTopics, $expandedTopics, $patternLengths];
    }

    public function testLegacyHubStillReceivesLegacyPublisherClaim(): void
    {
        $driver = new class (array_merge(self::JWT_KEYS, [
            'hubUrl' => 'https://social.example.com/.well-known/mercure',
            'protocolVersion' => '0.x',
        ])) extends MercurePushDriver {
            public function getPublisherToken(): string
            {
                return $this->hub->getProvider()->getJwt();
            }
        };

        $publisher = JWT::decode($driver->getPublisherToken(), new Key(self::JWT_KEYS['jwtKeyPublisher'], 'HS256'));
        static::assertSame(['*'], $publisher->mercure->publish);
        static::assertObjectNotHasProperty('authorization_details', $publisher);
        static::assertSame('0.x', $driver->getJsConfig()['options']['protocolVersion']);
    }
}
