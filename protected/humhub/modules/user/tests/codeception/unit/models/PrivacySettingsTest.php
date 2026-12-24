<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\modules\user\tests\codeception\unit\models;

use humhub\modules\user\models\forms\PrivacySettings;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class PrivacySettingsTest extends HumHubDbTestCase
{
    public function testVisibilityIsIgnoredWhenNotOffered(): void
    {
        // Without guest access the form has no visibility field
        static::allowGuestAccess(false);
        $user = static::becomeUser('User2');

        $this->assertTrue($this->createModel($user, User::VISIBILITY_HIDDEN)->save());
        $this->assertEquals(User::VISIBILITY_REGISTERED_ONLY, User::findOne(['id' => $user->id])->visibility);
    }

    public function testVisibilityIsIgnoredWhenNotEditable(): void
    {
        // An invisible user sees the field disabled
        static::allowGuestAccess();
        $user = static::becomeUser('User2');
        $user->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);

        $this->assertTrue($this->createModel($user, User::VISIBILITY_ALL)->save());
        $this->assertEquals(User::VISIBILITY_HIDDEN, User::findOne(['id' => $user->id])->visibility);
    }

    public function testVisibilityIsValidatedWhenEditable(): void
    {
        static::allowGuestAccess();
        $user = static::becomeUser('User2');

        $this->assertTrue($this->createModel($user, User::VISIBILITY_ALL)->save());
        $this->assertEquals(User::VISIBILITY_ALL, User::findOne(['id' => $user->id])->visibility);

        $model = $this->createModel($user, User::VISIBILITY_HIDDEN);
        $this->assertFalse($model->save());
        $this->assertTrue($model->hasErrors('visibility'));
        $this->assertEquals(User::VISIBILITY_ALL, User::findOne(['id' => $user->id])->visibility);

        // Administrators may choose "Invisible"
        $admin = static::becomeUser('Admin');
        $this->assertTrue($this->createModel($admin, User::VISIBILITY_HIDDEN)->save());
        $this->assertEquals(User::VISIBILITY_HIDDEN, User::findOne(['id' => $admin->id])->visibility);
    }

    private function createModel(User $user, int $postedVisibility): PrivacySettings
    {
        $model = new PrivacySettings(['user' => $user]);
        $model->load([$model->formName() => ['visibility' => $postedVisibility]]);

        return $model;
    }
}
