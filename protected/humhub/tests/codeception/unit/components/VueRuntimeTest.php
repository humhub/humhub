<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components;

use humhub\components\View;
use humhub\components\VueRuntime;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\helpers\Json;

class VueRuntimeTest extends HumHubDbTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Yii::$app->runtimeCache->flush();
    }

    public function testImportMapPointsVueAndTheRuntime()
    {
        $html = VueRuntime::renderImportMap();

        $this->assertStringStartsWith('<script type="importmap"', $html);
        $map = Json::decode(strip_tags($html));
        $this->assertMatchesRegularExpression('#/vue\.runtime\.esm-browser\.prod\.js\?v=3\.\d+\.\d+$#', $map['imports']['vue']);
        $version = VueRuntime::readManifest('@humhub/resources', 'js/humhub.core.vue.js')['version'];
        $this->assertStringEndsWith('/js/humhub.core.vue.js?v=' . $version, $map['imports']['@humhub/vue']);
    }

    /**
     * The runtime loads the bundle of a module when one of its components is used: by the manifests of the enabled
     * modules, core modules included.
     */
    public function testJsConfigListsTheComponentsOfTheModulesAndTheirBundles()
    {
        $config = VueRuntime::getJsConfig();

        $this->assertSame('like', $config['components']['LikeButton']);
        $this->assertSame('user', $config['components']['UserImage']);
        $this->assertStringEndsWith('/js/humhub.like.vue.js?v=' . VueRuntime::readManifest('@like/resources', 'js/humhub.like.vue.js')['version'], $config['modules']['like']);
        // The core components are in the runtime, nothing to load
        $this->assertArrayNotHasKey('DataTable', $config['components']);
    }

    /**
     * An ES module is one module per URL: the runtime's loader imports the file the script tag loads.
     */
    public function testTheBundleUrlIsTheOneTheAssetBundleRegisters()
    {
        $view = new View();
        $bundle = Yii::$app->assetManager->getBundle(\humhub\modules\like\assets\LikeVueAsset::class);
        $bundle->registerAssetFiles($view);

        $this->assertStringContainsString('src="' . VueRuntime::getJsConfig()['modules']['like'] . '"', implode("\n", array_merge(...array_values($view->jsFiles))));
    }

    public function testPreloadsTheBundleOfTheModuleOfAComponent()
    {
        $view = new View();
        VueRuntime::preload($view, 'LikeButton');

        $this->assertSame(VueRuntime::getJsConfig()['modules']['like'], $this->hrefOf($view));
    }

    /**
     * The core components are in the runtime, which every page loads anyway.
     */
    public function testPreloadsNothingForACoreComponent()
    {
        $view = new View();
        VueRuntime::preload($view, 'DataTable');

        $this->assertSame([], $view->linkTags);
    }

    public function testPreloadsNothingForAnUnknownComponent()
    {
        $view = new View();
        VueRuntime::preload($view, 'NoSuchComponent');

        $this->assertSame([], $view->linkTags);
    }

    private function hrefOf(View $view): string
    {
        $this->assertCount(1, $view->linkTags);
        preg_match('#href="([^"]+)" rel="modulepreload"#', reset($view->linkTags), $match);

        return html_entity_decode($match[1] ?? '');
    }
}
