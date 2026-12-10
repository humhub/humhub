<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\friendship\tests\codeception\fixtures;

use humhub\modules\friendship\models\FriendShip;
use yii\test\ActiveFixture;

class FriendshipFixture extends ActiveFixture
{
    public $modelClass = FriendShip::class;
    public $dataFile = '@modules/friendship/tests/codeception/fixtures/data/friendship.php';
}
