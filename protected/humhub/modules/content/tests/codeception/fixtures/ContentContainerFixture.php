<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\tests\codeception\fixtures;

use humhub\modules\content\models\ContentContainer;
use humhub\modules\content\tests\codeception\fixtures\ContentContainerDefaultPermissionFixture;
use humhub\modules\content\tests\codeception\fixtures\ContentContainerModuleFixture;
use humhub\modules\content\tests\codeception\fixtures\ContentContainerPermissionFixture;
use humhub\modules\content\tests\codeception\fixtures\ContentContainerSettingFixture;
use yii\test\ActiveFixture;

class ContentContainerFixture extends ActiveFixture
{
    public $modelClass = ContentContainer::class;
    public $dataFile = '@modules/content/tests/codeception/fixtures/data/contentcontainer.php';

    public $depends = [
        ContentContainerDefaultPermissionFixture::class,
        ContentContainerPermissionFixture::class,
        ContentContainerSettingFixture::class,
        ContentContainerModuleFixture::class,
    ];

}
