<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\fixtures;

use humhub\modules\user\models\Mentioning;
use yii\test\ActiveFixture;

class UserMentioningFixture extends ActiveFixture
{
    public $modelClass = Mentioning::class;
    public $dataFile = '@modules/user/tests/codeception/fixtures/data/user_mentioning.php';

}
