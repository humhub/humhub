<?php

declare(strict_types=1);

namespace humhub\modules\activity\tests\codeception\fixtures;

use yii\test\ActiveFixture;
use humhub\modules\activity\models\Activity;

class ActivityFixture extends ActiveFixture
{
    public $modelClass = Activity::class;
    public $dataFile = '@modules/activity/tests/codeception/fixtures/data/activity.php';
}
