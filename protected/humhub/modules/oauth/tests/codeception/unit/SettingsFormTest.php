<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\tests\codeception\unit;

use humhub\modules\oauth\models\forms\SettingsForm;
use tests\codeception\_support\HumHubDbTestCase;

class SettingsFormTest extends HumHubDbTestCase
{
    public function testOpenidIsNoScopeForTokens(): void
    {
        $this->becomeUser('Admin');
        $form = new SettingsForm();
        $form->patScopes = ['openid'];

        $this->assertArrayHasKey('content:read', $form->getScopeOptions());
        $this->assertArrayNotHasKey('openid', $form->getScopeOptions());
        $this->assertFalse($form->validate(['patScopes']));
    }
}
