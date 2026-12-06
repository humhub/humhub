<?php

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
    public function testArtifactFilesExistAfterBuild()
    {
        $path = Yii::getAlias('@humhub/resources/js/vue');
        foreach (['humhub-vue.js', 'humhub.core.vue.js'] as $file) {
            $this->assertFileExists($path . '/' . $file);
            $this->assertFileExists($path . '/' . $file . '.map');
        }
        $this->assertNotEmpty(glob($path . '/chunks/runtime-*.js'));
        $this->assertFileExists($path . '/manifest.json');
    }

    /**
     * ES modules cannot be concatenated into the compressed bundles: the core bundle loads them on its own.
     */
    public function testIsOnEveryPageButNoPartOfTheCompressedBundle()
    {
        $this->assertNotContains(CoreVueAsset::class, CoreBundleAsset::STATIC_DEPENDS);
        $this->assertContains(CoreVueAsset::class, (new \ReflectionClass(CoreBundleAsset::class))->getDefaultProperties()['depends']);
    }

    public function testRegistersTheRuntimeAndTheCoreComponentsAsModulesWithTheVersionOfTheBuild()
    {
        $view = new View();
        CoreVueAsset::register($view);
        $view->getAssetManager()->getBundle(CoreVueAsset::class)->registerAssetFiles($view);

        $scripts = implode("\n", array_merge(...array_values($view->jsFiles)));
        $version = \humhub\components\VueRuntime::readManifest('@humhub/resources')['version'];
        $this->assertMatchesRegularExpression('#<script type="module" src="[^"?]+/js/vue/humhub-vue\.js\?v=' . $version . '"#', $scripts);
        $this->assertMatchesRegularExpression('#<script type="module" src="[^"?]+/js/vue/humhub\.core\.vue\.js\?v=' . $version . '"#', $scripts);
    }
}
