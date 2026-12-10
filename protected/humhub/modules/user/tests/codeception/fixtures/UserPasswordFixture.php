<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\fixtures;

use humhub\modules\user\models\Password;
use yii\test\ActiveFixture;

class UserPasswordFixture extends ActiveFixture
{
    public $modelClass = Password::class;
    public $dataFile = '@modules/user/tests/codeception/fixtures/data/user_password.php';

}
