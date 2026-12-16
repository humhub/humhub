<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\live;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use humhub\modules\live\driver\MercurePushDriver;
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
