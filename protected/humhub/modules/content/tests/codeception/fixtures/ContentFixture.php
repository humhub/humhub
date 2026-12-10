<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\tests\codeception\fixtures;

use humhub\modules\content\models\Content;
use humhub\modules\content\tests\codeception\fixtures\ContentContainerFixture;
use humhub\modules\content\tests\codeception\fixtures\ContentContainerTagFixture;
use humhub\modules\content\tests\codeception\fixtures\ContentContainerTagRelationFixture;
use humhub\modules\content\tests\codeception\fixtures\ContentTagFixture;
use humhub\modules\content\tests\codeception\fixtures\ContentTagRelationFixture;
use yii\test\ActiveFixture;
use humhub\modules\like\tests\codeception\fixtures\LikeFixture;
use humhub\modules\post\tests\codeception\fixtures\PostFixture;
use humhub\modules\comment\tests\codeception\fixtures\CommentFixture;

class ContentFixture extends ActiveFixture
{
    public $modelClass = Content::class;
    public $dataFile = '@modules/content/tests/codeception/fixtures/data/content.php';

    public $depends = [
        ContentContainerFixture::class,
        ContentTagFixture::class,
        ContentTagRelationFixture::class,
        ContentContainerTagFixture::class,
        ContentContainerTagRelationFixture::class,
        PostFixture::class,
        CommentFixture::class,
        LikeFixture::class,
    ];

}
