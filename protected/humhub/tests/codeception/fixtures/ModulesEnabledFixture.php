<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\fixtures;

use humhub\models\ModuleEnabled;
use yii\test\ActiveFixture;

class ModulesEnabledFixture extends ActiveFixture
{
    public $modelClass = ModuleEnabled::class;

}
