<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\assets;

use humhub\assets\AppAsset;
use humhub\assets\CoreApiAsset;
use humhub\assets\VueAsset;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class VueAssetTest extends HumHubDbTestCase
{
    public function testTheEsModuleBuildsExist(): void
    {
        $path = Yii::getAlias('@npm/vue/dist');
        $this->assertFileExists($path . '/vue.runtime.esm-browser.js');
        $this->assertFileExists($path . '/vue.runtime.esm-browser.prod.js');
    }

    public function testTheProductionBuildOutsideDebugMode(): void
    {
        // The test environment uses the production assets
        $this->assertSame('vue.runtime.esm-browser.prod.js', VueAsset::moduleFile());
    }

    /**
     * The import map points `vue` to it: the bundle registers no script, and the compressed bundles do not contain it.
     */
    public function testRegistersNoScriptAndIsNoPartOfTheCompressedBundles(): void
    {
        $this->assertSame([], (new VueAsset())->js);
        $this->assertNotContains(VueAsset::class, AppAsset::STATIC_DEPENDS);
        $this->assertNotContains(VueAsset::class, (new \ReflectionClass(CoreApiAsset::class))->getDefaultProperties()['depends']);
    }
}
