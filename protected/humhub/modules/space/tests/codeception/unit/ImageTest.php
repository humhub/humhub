<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space\tests\codeception\unit;

use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\Image;
use tests\codeception\_support\HumHubDbTestCase;

class ImageTest extends HumHubDbTestCase
{
    public function testAltIsEncodedOnce(): void
    {
        $space = Space::findOne(['id' => 1]);
        $space->name = 'Sample Space & Co';

        $html = Image::widget(['space' => $space]);

        $this->assertStringContainsString('alt="Sample Space &amp; Co"', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }
}
