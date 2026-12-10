<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2021 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\tests\codeception\fixtures;

use humhub\modules\content\models\ContentContainerDefaultPermission;
use yii\test\ActiveFixture;

class ContentContainerDefaultPermissionFixture extends ActiveFixture
{
    public $modelClass = ContentContainerDefaultPermission::class;
    public $dataFile = '@modules/content/tests/codeception/fixtures/data/contentcontainer_default_permission.php';
}
