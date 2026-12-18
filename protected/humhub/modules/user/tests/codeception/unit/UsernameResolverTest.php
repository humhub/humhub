<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\unit;

use humhub\modules\user\models\User;
use humhub\modules\user\source\GenericUserSource;
use humhub\modules\user\source\UsernameResolver;
use humhub\modules\user\source\UserSourceInterface;
use tests\codeception\_support\HumHubDbTestCase;

/**
 * The usernames a user source resolves for new users never start with the prefix of deleted users (`deleted-`)
 */
class UsernameResolverTest extends HumHubDbTestCase
{
    public function testAGivenReservedUsernameGetsAnotherOne(): void
    {
        $resolver = new UsernameResolver();

        $this->assertSame('deleted_anna', $resolver->resolve(['username' => 'deleted-anna'], UserSourceInterface::USERNAME_AUTO_GENERATE));
        $this->assertSame('Deleted_Anna', $resolver->resolve(['username' => 'Deleted-Anna'], UserSourceInterface::USERNAME_REQUIRE));
    }

    public function testAGivenReservedUsernameIsAnErrorWhereAGivenNameMustBeKept(): void
    {
        $this->assertNull((new UsernameResolver())->resolve(['username' => 'DELETED-anna'], UserSourceInterface::USERNAME_AUTO_OR_ERROR));
    }

    public function testAGeneratedUsernameIsNotReserved(): void
    {
        $resolver = new UsernameResolver();

        $this->assertSame('deleted_items', $resolver->resolve(['email' => 'deleted-items@example.com'], UserSourceInterface::USERNAME_AUTO_GENERATE));
        $this->assertSame('Deleted_Items', $resolver->resolve(['email' => 'Deleted-Items@example.com'], UserSourceInterface::USERNAME_AUTO_OR_ERROR));
    }

    public function testTheOtherUsernameIsUniqueToo(): void
    {
        User::findOne(['id' => 2])->updateAttributes(['username' => 'deleted_anna']);

        $this->assertSame('deleted_anna_2', (new UsernameResolver())->resolve(['username' => 'deleted-anna'], UserSourceInterface::USERNAME_AUTO_GENERATE));
    }

    public function testAUserSourceCreatesTheUserWithTheOtherUsername(): void
    {
        $source = new GenericUserSource(['id' => 'ext-source']);

        $user = $source->createUser(['email' => 'deleted-items@example.com']);

        $this->assertInstanceOf(User::class, $user);
        $this->assertSame('deleted_items', $user->username);
    }

    public function testAUserSourceRefusesAReservedUsernameItIsGiven(): void
    {
        static::logInitialize();
        $source = new GenericUserSource(['id' => 'ext-source']);

        $this->assertNull($source->createUser(['username' => 'deleted-anna', 'email' => 'anna@example.com']));
        static::assertLogRegexCount(1, '/could not create user.*reserved/s', null, ['user']);
        $this->assertNull(User::findOne(['email' => 'anna@example.com']));
    }
}
