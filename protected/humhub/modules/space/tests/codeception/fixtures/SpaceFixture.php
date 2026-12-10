<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space\tests\codeception\fixtures;

use humhub\modules\content\tests\codeception\fixtures\ContentContainerFixture;
use humhub\modules\space\models\Space;
use yii\test\ActiveFixture;

class SpaceFixture extends ActiveFixture
{
    public $modelClass = Space::class;
    public $depends = [
        ContentContainerFixture::class,
    ];

}
