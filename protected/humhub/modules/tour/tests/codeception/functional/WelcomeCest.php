<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tour\functional;

use tour\FunctionalTester;

class WelcomeCest
{
    /**
     * The upload button on the profile image of the welcome dialog is in the Tab order and named (WCAG 2.1.1, 4.1.2)
     */
    public function testProfileImageUploadIsNamed(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/tour/tour/welcome');

        $I->seeElement('.image-upload-container span.profile-image-upload[role="button"][tabindex="0"][aria-label="Upload profile image"]');
    }
}
