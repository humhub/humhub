<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\assets;

use humhub\assets\CoreBundleAsset;
use humhub\assets\CoreVueAsset;
use humhub\components\View;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class CoreVueAssetTest extends HumHubDbTestCase
{
    public function testArtifactIsOneFileAfterBuild(): void
    {
        $files = array_map('basename', glob(Yii::getAlias('@humhub/resources/js') . '/humhub.core.vue.*'));
        sort($files);

        $this->assertSame(['humhub.core.vue.js', 'humhub.core.vue.js.map', 'humhub.core.vue.json'], $files);
    }

    /**
     * ES modules cannot be concatenated into the compressed bundles: the core bundle loads them on its own.
     */
    public function testIsOnEveryPageButNoPartOfTheCompressedBundle(): void
    {
        $this->assertNotContains(CoreVueAsset::class, CoreBundleAsset::STATIC_DEPENDS);
        $this->assertContains(CoreVueAsset::class, (new \ReflectionClass(CoreBundleAsset::class))->getDefaultProperties()['depends']);
    }

    public function testRegistersTheRuntimeAsModuleWithTheVersionOfTheBuild(): void
    {
        $view = new View();
        CoreVueAsset::register($view);
        $view->getAssetManager()->getBundle(CoreVueAsset::class)->registerAssetFiles($view);

        $scripts = implode("\n", array_merge(...array_values($view->jsFiles)));
        $version = \humhub\components\VueRuntime::readManifest('@humhub/resources', CoreVueAsset::RUNTIME)['version'];
        $this->assertMatchesRegularExpression('#<script type="module" src="[^"?]+/js/humhub\.core\.vue\.js\?v=' . $version . '"#', $scripts);
    }
}
