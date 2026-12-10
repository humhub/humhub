<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\tests\codeception\fixtures;

use humhub\modules\content\models\ContentContainerPermission;
use yii\test\ActiveFixture;

class ContentContainerPermissionFixture extends ActiveFixture
{
    public $modelClass = ContentContainerPermission::class;
    public $dataFile = '@modules/content/tests/codeception/fixtures/data/contentcontainer_permission.php';
}
