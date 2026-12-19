<?php

declare(strict_types=1);

namespace tests\codeception\unit\models;

use humhub\modules\user\models\User;
use humhub\modules\user\Module;
use humhub\modules\user\notifications\FollowedNotification;
use humhub\modules\user\notifications\MentionedNotification;
use humhub\modules\user\permissions\PeopleAccess;
use humhub\modules\user\permissions\ViewAboutPage;
use tests\codeception\_support\HumHubDbTestCase;

class UserModuleTest extends HumHubDbTestCase
{
    public function testModuleMethods(): void
    {
        $module = new Module('user');

        $this->assertEquals([new ViewAboutPage()], $module->getPermissions(new User()));
        $this->assertEquals([new PeopleAccess()], $module->getPermissions());

        $this->assertEquals('User', $module->getName());

        $this->assertEqualsCanonicalizing([
            FollowedNotification::class,
            MentionedNotification::class,
        ], $module->getNotifications());

        $this->assertEquals([
            '/^.{5,255}$/' => 'Password needs to be at least 5 characters long.',
        ], $module->getPasswordStrength());

        $module->passwordStrength = [
            '/^$/' => 'test',
        ];

        $this->assertTrue($module->isCustomPasswordStrength());

        $this->assertEquals([
            '/^$/' => 'test',
        ], $module->getPasswordStrength());
    }
}
