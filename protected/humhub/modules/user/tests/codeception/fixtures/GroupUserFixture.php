<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\fixtures;

use humhub\modules\user\models\GroupUser;
use yii\test\ActiveFixture;

class GroupUserFixture extends ActiveFixture
{
    public $modelClass = GroupUser::class;
    public $dataFile = '@modules/user/tests/codeception/fixtures/data/group_user.php';

    public $depends = [
        UserFixture::class,
        GroupFixture::class,
    ];

}
