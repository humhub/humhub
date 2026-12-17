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

    public function testGroupedSubscriberTopicsRespectPatternBudgets(): void
    {
        $publicIds = range(200001, 200020);
        $memberIds = range(300001, 303000);
        $ownerId = 400001;
        $driverConfig = self::JWT_KEYS + ['hubUrl' => 'https://social.example.com/.well-known/mercure'];
        $previousIdentity = Yii::$app->user->getIdentity();
        $cacheKey = Module::$legitimateCachePrefix . $ownerId;
        Yii::$app->cache->set($cacheKey, [
            Content::VISIBILITY_PUBLIC => $publicIds,
            Content::VISIBILITY_PRIVATE => $memberIds,
            Content::VISIBILITY_OWNER => [$ownerId],
        ]);
        Yii::$app->user->setIdentity(new class (['id' => $ownerId, 'guid' => 'test-user-guid']) extends User {
            public function mustChangePassword(): bool
            {
                return false;
            }
        });

        try {
            $key = new Key(self::JWT_KEYS['jwtKeySubscriber'], 'HS256');
            $exact = JWT::decode((new MercurePushDriver($driverConfig))->getSubscriberToken(), $key);
            $grouped = JWT::decode((new MercurePushDriver($driverConfig + ['groupSubscriberTopics' => true]))->getSubscriberToken(), $key);
            $legacy = JWT::decode((new MercurePushDriver($driverConfig + [
                'groupSubscriberTopics' => true,
                'protocolVersion' => '0.x',
            ]))->getSubscriberToken(), $key);
        } finally {
            Yii::$app->user->setIdentity($previousIdentity);
            Yii::$app->cache->delete($cacheKey);
        }

        $exactTopics = array_column($exact->authorization_details[0]->topics, 'match');
        static::assertCount(6023, $exactTopics);
        static::assertSame($exactTopics, $legacy->mercure->subscribe);
        $expandedTopics = [];
        $fallbackTopics = [];
        $patternLengths = [];
        foreach ($grouped->authorization_details[0]->topics as $topic) {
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

        static::assertGreaterThanOrEqual(3, count($patternLengths));
        static::assertLessThan(4096, max($patternLengths));
        static::assertLessThanOrEqual(8192, array_sum($patternLengths));
        static::assertLessThan(7, 8192 - array_sum($patternLengths));
        static::assertContains('/humhub/live/2-400001', $fallbackTopics);
        static::assertContains('/humhub/live/0-303000', $fallbackTopics);
        static::assertEqualsCanonicalizing($exactTopics, array_merge($fallbackTopics, $expandedTopics));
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
