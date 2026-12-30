<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\models\forms;

use humhub\models\forms\CropProfileImage;
use tests\codeception\_support\HumHubDbTestCase;

class CropProfileImageTest extends HumHubDbTestCase
{
    public function testBoxIsValid(): void
    {
        $this->assertTrue($this->createForm(['cropX' => 0, 'cropY' => 0, 'cropW' => 1, 'cropH' => 1])->validate());
        $this->assertTrue($this->createForm(['cropX' => 10, 'cropY' => 20, 'cropW' => 150, 'cropH' => 150])->validate());
    }

    public function testNegativeOrEmptyBoxIsInvalid(): void
    {
        foreach (['cropX' => -1, 'cropY' => -1, 'cropW' => 0, 'cropH' => 0] as $attribute => $value) {
            $model = $this->createForm(array_merge(['cropX' => 0, 'cropY' => 0, 'cropW' => 150, 'cropH' => 150], [$attribute => $value]));

            $this->assertFalse($model->validate(), $attribute);
            $this->assertTrue($model->hasErrors($attribute), $attribute);
        }
    }

    private function createForm(array $values): CropProfileImage
    {
        $model = new CropProfileImage();
        $this->assertTrue($model->load(['CropProfileImage' => $values]));

        return $model;
    }
}
