<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\fixtures;

use humhub\modules\user\models\Group;
use humhub\modules\user\tests\codeception\fixtures\GroupUserFixture;
use yii\test\ActiveFixture;

class GroupFixture extends ActiveFixture
{
    public $modelClass = Group::class;
    public $dataFile = '@modules/user/tests/codeception/fixtures/data/group.php';

    public $depends = [
        GroupUserFixture::class,
    ];

}
