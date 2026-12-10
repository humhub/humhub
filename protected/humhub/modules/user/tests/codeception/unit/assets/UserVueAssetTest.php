<?php

declare(strict_types=1);

namespace tests\codeception\unit\assets;

use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class UserVueAssetTest extends HumHubDbTestCase
{
    public function testArtifactFilesExistAfterBuild(): void
    {
        $path = Yii::getAlias('@user/resources/js');
        $this->assertFileExists($path . '/humhub.user.vue.js');
        $this->assertFileExists($path . '/humhub.user.vue.js.map');
        $this->assertFileExists($path . '/humhub.user.vue.json');
    }
}
