<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\unit;

use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class ImageTest extends HumHubDbTestCase
{
    public function testAltIsEncodedOnce(): void
    {
        $user = User::findOne(['id' => 2]);
        $user->profile->firstname = 'Sample User &';
        $user->profile->lastname = 'Co';
        // The display name is cached per request
        Yii::$app->runtimeCache->flush();

        $html = Image::widget(['user' => $user, 'link' => false]);

        $this->assertStringContainsString('alt="Profile picture of Sample User &amp; Co"', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }
}
