<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\tests\codeception\unit;

use humhub\modules\oauth\services\UserinfoService;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class UserinfoServiceTest extends HumHubDbTestCase
{
    private const PROFILE_CLAIMS = ['sub', 'name', 'preferred_username', 'given_name', 'family_name', 'picture', 'profile', 'locale', 'zoneinfo'];

    public function testProfileScopeReturnsTheProfileClaims(): void
    {
        $user = User::findOne(['id' => 2]);

        $claims = (new UserinfoService())->getClaims($user, ['profile']);

        $this->assertSame(self::PROFILE_CLAIMS, array_keys($claims));
        $this->assertSame($user->guid, $claims['sub']);
        $this->assertSame($user->displayName, $claims['name']);
        $this->assertSame('User1', $claims['preferred_username']);
        $this->assertSame('Peter', $claims['given_name']);
        $this->assertSame('Tester', $claims['family_name']);
        $this->assertSame('en-US', $claims['locale']);
        $this->assertStringStartsWith('http', $claims['picture']);
        $this->assertSame($user->getUrl(true), $claims['profile']);
    }

    public function testEmailScopeReturnsTheEmailOnly(): void
    {
        $user = User::findOne(['id' => 2]);

        $claims = (new UserinfoService())->getClaims($user, ['email']);

        $this->assertSame(['sub' => $user->guid, 'email' => 'user1@example.com', 'email_verified' => true], $claims);
    }

    public function testFullReturnsEveryClaim(): void
    {
        $user = User::findOne(['id' => 2]);
        $user->updateAttributes(['time_zone' => 'Europe/Berlin']);

        $claims = (new UserinfoService())->getClaims($user, ['full']);

        $this->assertSame([...self::PROFILE_CLAIMS, 'email', 'email_verified'], array_keys($claims));
        $this->assertSame('Europe/Berlin', $claims['zoneinfo']);
    }

    public function testEmptyValuesAreOmitted(): void
    {
        $user = User::findOne(['id' => 2]);
        $user->updateAttributes(['language' => '', 'time_zone' => null]);
        $user->profile->updateAttributes(['lastname' => '']);

        $claims = (new UserinfoService())->getClaims($user, ['profile']);

        $this->assertArrayNotHasKey('locale', $claims);
        $this->assertArrayNotHasKey('family_name', $claims);
        // without a time zone of their own, the user's is the default one
        $this->assertSame(Yii::$app->settings->get('defaultTimeZone', Yii::$app->timeZone), $claims['zoneinfo']);
        $this->assertSame('Peter', $claims['given_name']);
    }

    public function testOpenidScopeReturnsTheSubjectOnly(): void
    {
        $user = User::findOne(['id' => 2]);

        $this->assertSame(['sub' => $user->guid], (new UserinfoService())->getClaims($user, ['openid']));
    }

    public function testOtherScopesReturnTheSubjectOnly(): void
    {
        $user = User::findOne(['id' => 2]);

        $this->assertSame(['sub' => $user->guid], (new UserinfoService())->getClaims($user, ['account:read']));
    }
}
