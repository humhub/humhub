<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit;

use humhub\modules\ldap\connection\LdapConnectionConfig;
use humhub\modules\ldap\connection\LdapConnectionRegistry;
use humhub\modules\ldap\Module;
use humhub\modules\ldap\source\LdapUserSource;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

/**
 * A directory username that starts with the prefix of deleted users (`deleted-`) is refused, with a warning in the
 * log; the sync goes on with the next entry ({@see LdapUserSource::syncUsers()}).
 *
 * No real LDAP server is required.
 */
class LdapReservedUsernameTest extends HumHubDbTestCase
{
    private LdapUserSource $source;

    protected function _before(): void
    {
        parent::_before();

        $registry = new LdapConnectionRegistry();
        $registry->setConfigs(['ldap' => new LdapConnectionConfig([
            'usernameAttribute' => 'uid',
            'emailAttribute' => 'mail',
            'idAttribute' => 'objectguid',
        ])]);
        /** @var Module $module */
        $module = Yii::$app->getModule('ldap');
        $module->setConnectionRegistry($registry);

        $this->source = new LdapUserSource(['connectionId' => 'ldap', 'id' => 'ldap']);
        Yii::$app->userSourceCollection->setUserSource('ldap', $this->source);
        static::logInitialize();
    }

    public function testAUserWithAReservedUsernameIsNotCreated(): void
    {
        $attributes = ['email' => 'anna@example.com', 'firstname' => 'Anna', 'lastname' => 'Tester'];

        $this->assertNull($this->source->createUser(['username' => 'Deleted-Anna'] + $attributes));

        static::assertLogRegexCount(1, '/Could not create LDAP user.*reserved/s', null, ['ldap']);
        $this->assertNull(User::findOne(['email' => 'anna@example.com']));
        // the same entry with another name
        $this->assertInstanceOf(User::class, $this->source->createUser(['username' => 'anna'] + $attributes));
    }

    public function testAUserIsNotRenamedToAReservedUsername(): void
    {
        $user = User::findOne(['id' => 2]);
        $user->updateAttributes(['user_source' => 'ldap']);

        $this->assertFalse($this->source->updateUser($user, ['username' => 'deleted-anna', 'email' => $user->email]));

        static::assertLogRegexCount(1, '/Could not update LDAP user \(2\).*reserved/s', null, ['ldap']);
        $this->assertSame('User1', User::findOne(['id' => 2])->username);
    }
}
