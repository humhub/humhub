<?php

declare(strict_types=1);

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

    public function testImportMapPointsVueAndTheRuntime(): void
    {
        $html = VueRuntime::renderImportMap();

        $this->assertStringStartsWith('<script type="importmap"', $html);
        $map = Json::decode(strip_tags($html));
        $this->assertMatchesRegularExpression('#/vue\.runtime\.esm-browser\.prod\.js\?v=3\.\d+\.\d+$#', $map['imports']['vue']);
        $version = VueRuntime::readManifest('@humhub/resources', 'js/humhub.core.vue.js')['version'];
        $this->assertStringEndsWith('/js/humhub.core.vue.js?v=' . $version, $map['imports']['@humhub/vue']);
    }

    /**
     * In a browser without import maps the runtime cannot start: a classic inline script shows a notice.
     */
    public function testBrowserCheckIsAClassicScriptCalledWithTheMessage(): void
    {
        $html = VueRuntime::renderBrowserCheck();

        // With the nonce of the content security policy, when there is one
        $this->assertMatchesRegularExpression('#^<script( nonce="[^"]+")?>/\*\*#', $html);
        $this->assertStringContainsString("HTMLScriptElement.supports('importmap')", $html);
        $this->assertStringContainsString("role', 'alert'", $html);
        $this->assertStringEndsWith('})("Your browser is outdated, so parts of this site do not work. Please update it or use another browser.");</script>', $html);
    }

    /**
     * The runtime loads the bundle of a module when one of its components is used: by the manifests of the enabled
     * modules, core modules included.
     */
    public function testJsConfigListsTheComponentsOfTheModulesAndTheirBundles(): void
    {
        $config = VueRuntime::getJsConfig();

        $this->assertSame('like', $config['components']['LikeButton']);
        $this->assertSame('user', $config['components']['UserImage']);
        $this->assertStringEndsWith('/js/humhub.like.vue.js?v=' . VueRuntime::readManifest('@like/resources', 'js/humhub.like.vue.js')['version'], $config['modules']['like']);
        // The core components are in the runtime, nothing to load
        $this->assertArrayNotHasKey('DataTable', $config['components']);
    }

    /**
     * Which module provides a component and whose override applies does not depend on the order in which bundles
     * load, nor on the order in which modules were enabled: the id that sorts first, a theme's override before a
     * module's.
     */
    public function testJsConfigOrdersDuplicatesAndOverridesByModuleId(): void
    {
        $this->fakeManifest('user', ['UserImage'], ['DataTable']);
        $this->fakeManifest('like', ['LikeButton', 'UserImage'], ['DataTable']);
        $this->fakeManifest('space', ['SpaceImage'], ['DataTable', 'PageHeader'], true);

        $config = VueRuntime::getJsConfig();

        $this->assertSame('like', $config['components']['UserImage']);
        $this->assertSame(['space', 'like', 'user'], $config['overrides']['DataTable']);
        $this->assertSame(['space'], $config['overrides']['PageHeader']);
    }

    /**
     * The filter types, picker sources and images of the modules: the runtime loads a module's bundle when the data of
     * a page names one.
     */
    public function testJsConfigListsTheRegistrationsOfTheModules(): void
    {
        $config = VueRuntime::getJsConfig();

        // From the committed manifests of the core modules
        $this->assertSame('user', $config['registrations']['filterType']['user']);
        $this->assertSame('topic', $config['registrations']['pickerSource']['topic']);
        $this->assertSame('space', $config['registrations']['pickerImage']['space']);
    }

    /**
     * An ES module is one module per URL: the runtime's loader imports the file the script tag loads.
     */
    public function testTheBundleUrlIsTheOneTheAssetBundleRegisters(): void
    {
        $view = new View();
        $bundle = Yii::$app->assetManager->getBundle(\humhub\modules\like\assets\LikeVueAsset::class);
        $bundle->registerAssetFiles($view);

        $this->assertStringContainsString('src="' . VueRuntime::getJsConfig()['modules']['like'] . '"', implode("\n", array_merge(...array_values($view->jsFiles))));
    }

    public function testPreloadsTheBundleOfTheModuleOfAComponent(): void
    {
        $view = new View();
        VueRuntime::preload($view, 'LikeButton');

        $this->assertSame(VueRuntime::getJsConfig()['modules']['like'], $this->hrefOf($view));
    }

    /**
     * The core components are in the runtime, which every page loads anyway.
     */
    public function testPreloadsNothingForACoreComponent(): void
    {
        $view = new View();
        VueRuntime::preload($view, 'DataTable');

        $this->assertSame([], $view->linkTags);
    }

    public function testPreloadsNothingForAnUnknownComponent(): void
    {
        $view = new View();
        VueRuntime::preload($view, 'NoSuchComponent');

        $this->assertSame([], $view->linkTags);
    }

    /**
     * A manifest as the build writes it, in place of the module's own for this request.
     *
     * @param string[] $components
     * @param string[] $overrides
     */
    private function fakeManifest(string $moduleId, array $components, array $overrides, bool $theme = false): void
    {
        $path = Yii::getAlias(VueRuntime::sourcePath($moduleId) . '/js/humhub.' . $moduleId . '.vue.json');
        $manifest = ['version' => 'test', 'components' => $components, 'overrides' => $overrides] + ($theme ? ['theme' => true] : []);

        Yii::$app->runtimeCache->set([VueRuntime::class, $path], $manifest);
    }

    private function hrefOf(View $view): string
    {
        $this->assertCount(1, $view->linkTags);
        preg_match('#href="([^"]+)" rel="modulepreload"#', reset($view->linkTags), $match);

        return html_entity_decode($match[1] ?? '');
    }
}
