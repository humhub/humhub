<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\tests\codeception\fixtures;

use humhub\modules\notification\models\Notification;
use humhub\modules\user\tests\codeception\fixtures\GroupUserFixture;
use yii\test\ActiveFixture;

class NotificationFixture extends ActiveFixture
{
    public $modelClass = Notification::class;
    public $dataFile = '@modules/notification/tests/codeception/fixtures/data/notification.php';

    public $depends = [
        GroupUserFixture::class,
    ];
}
