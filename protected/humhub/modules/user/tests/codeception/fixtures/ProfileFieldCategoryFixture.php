<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\fixtures;

use humhub\modules\user\models\ProfileFieldCategory;
use yii\test\ActiveFixture;

class ProfileFieldCategoryFixture extends ActiveFixture
{
    public $tableName = 'profile_field_category';
    public $modelClass = ProfileFieldCategory::class;
    public $dataFile = '@modules/user/tests/codeception/fixtures/data/profile_field_category.php';
}
