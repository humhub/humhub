<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space\tests\codeception\fixtures;

use humhub\modules\space\models\Membership;
use yii\test\ActiveFixture;

class SpaceMembershipFixture extends ActiveFixture
{
    public $modelClass = Membership::class;

}
