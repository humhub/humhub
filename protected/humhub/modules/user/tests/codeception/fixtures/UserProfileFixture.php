<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\fixtures;

use humhub\modules\user\models\Profile;
use humhub\modules\user\tests\codeception\fixtures\ProfileFieldFixture;
use yii\test\ActiveFixture;

class UserProfileFixture extends ActiveFixture
{
    public $modelClass = Profile::class;
    public $dataFile = '@modules/user/tests/codeception/fixtures/data/profile.php';

    public $depends = [
        ProfileFieldFixture::class,
    ];

}
