<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\unit\models;

use humhub\modules\user\models\forms\AccountSettings;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class AccountSettingsTest extends HumHubDbTestCase
{
    public function testVisibilityIsIgnoredWhenNotOffered()
    {
        // Without guest access the form has no visibility field
        static::allowGuestAccess(false);
        $user = static::becomeUser('User2');

        $model = $this->createModel($user, User::VISIBILITY_HIDDEN);

        $this->assertTrue($model->validate());
        $this->assertEquals(User::VISIBILITY_REGISTERED_ONLY, $model->visibility);
    }

    public function testVisibilityIsIgnoredWhenNotEditable()
    {
        // An invisible user sees the field disabled
        static::allowGuestAccess();
        $user = static::becomeUser('User2');
        $user->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);

        $model = $this->createModel($user, User::VISIBILITY_ALL);

        $this->assertTrue($model->validate());
        $this->assertEquals(User::VISIBILITY_HIDDEN, $model->visibility);
    }

    public function testVisibilityIsValidatedWhenEditable()
    {
        static::allowGuestAccess();
        $user = static::becomeUser('User2');

        $model = $this->createModel($user, User::VISIBILITY_ALL);
        $this->assertTrue($model->validate());
        $this->assertEquals(User::VISIBILITY_ALL, $model->visibility);

        $model = $this->createModel($user, User::VISIBILITY_HIDDEN);
        $this->assertFalse($model->validate());
        $this->assertTrue($model->hasErrors('visibility'));

        // Administrators may choose "Invisible"
        $admin = static::becomeUser('Admin');
        $model = $this->createModel($admin, User::VISIBILITY_HIDDEN);
        $this->assertTrue($model->validate());
        $this->assertEquals(User::VISIBILITY_HIDDEN, $model->visibility);
    }

    private function createModel(User $user, int $postedVisibility): AccountSettings
    {
        $model = new AccountSettings(['user' => $user]);
        $model->visibility = $user->visibility;
        $model->load(['AccountSettings' => ['visibility' => $postedVisibility]]);

        return $model;
    }
}
