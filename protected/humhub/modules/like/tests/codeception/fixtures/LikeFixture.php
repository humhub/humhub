<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\like\tests\codeception\fixtures;

use humhub\modules\like\models\Like;
use yii\test\ActiveFixture;

class LikeFixture extends ActiveFixture
{
    public $modelClass = Like::class;
    public $dataFile = '@modules/like/tests/codeception/fixtures/data/like.php';

}
