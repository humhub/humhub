<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components;

use humhub\components\View;
use ReflectionMethod;
use tests\codeception\_support\HumHubDbTestCase;
use yii\web\AssetBundle;
use Yii;

/**
 * An asset bundle opts in to the cascade layer `modules`, between the core and the theme, with
 * `cssOptions = ['layer' => 'modules']`.
 */
class ViewCssLayerTest extends HumHubDbTestCase
{
    private const MODULE_SOURCE = '@humhub/modules/file/resources';
    private const MODULE_CSS = 'css/humhub.ActiveFileUpload.css';

    private function cssFiles(View $view): string
    {
        return implode("\n", $view->cssFiles);
    }

    private function registerBundle(View $view, array $config): void
    {
        $name = 'test-css-layer-' . md5(serialize($config));
        Yii::$app->assetManager->bundles[$name] = new AssetBundle($config);
        $view->registerAssetBundle($name);
        $method = new ReflectionMethod($view, 'registerAssetFiles');
        $method->invoke($view, $name);
    }

    public function testLayeredCssFileIsImportedIntoItsLayer()
    {
        $view = new View();
        $view->registerCssFile('/static/test.css', ['layer' => 'modules', 'media' => 'print']);

        $this->assertMatchesRegularExpression(
            '#<style data-href="/static/test\.css\?v=[^"]+" data-layer="modules"[^>]*>'
            . '@import url\("/static/test\.css\?v=[^"]+"\) layer\(modules\) print;</style>#',
            $this->cssFiles($view),
        );
    }

    public function testCssFileWithOtherOptionsOrWithoutLayerStaysALink()
    {
        $view = new View();
        $view->registerCssFile('/static/a.css', ['layer' => 'modules', 'id' => 'a']);
        $view->registerCssFile('/static/b.css', ['layer' => false]);
        $view->registerCssFile('/static/c.css');

        $css = $this->cssFiles($view);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertSame(3, substr_count($css, '<link'));
        $this->assertStringNotContainsString('layer=', $css);
    }

    public function testInvalidLayerNameStaysALink()
    {
        $view = new View();
        $view->registerCssFile('/static/d.css', ['layer' => 'modules) screen; @import url(x']);

        $css = $this->cssFiles($view);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertSame(1, substr_count($css, '<link'));
    }

    public function testMediaThatCouldBreakOutOfTheImportStaysALink()
    {
        $view = new View();
        $view->registerCssFile('/static/e.css', ['layer' => 'modules', 'media' => 'print;}</style><script>x()</script>']);

        $css = $this->cssFiles($view);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertStringNotContainsString('<script>', $css);
        $this->assertSame(1, substr_count($css, '<link'));
    }

    public function testBundleOptsInToTheModulesLayer()
    {
        $view = new View();
        $this->registerBundle($view, [
            'sourcePath' => self::MODULE_SOURCE,
            'css' => [self::MODULE_CSS],
            'cssOptions' => ['layer' => View::MODULES_CSS_LAYER],
        ]);

        $this->assertMatchesRegularExpression(
            '#@import url\("[^"]+humhub\.ActiveFileUpload\.css[^"]*"\) layer\(modules\);#',
            $this->cssFiles($view),
        );
    }

    public function testModuleBundleWithoutOptInStaysALink()
    {
        $view = new View();
        $this->registerBundle($view, ['sourcePath' => self::MODULE_SOURCE, 'css' => [self::MODULE_CSS]]);

        $css = $this->cssFiles($view);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertMatchesRegularExpression('#<link[^>]+humhub\.ActiveFileUpload\.css#', $css);
    }

    public function testLayerOrderIsDeclaredBeforeAnyStylesheet()
    {
        $view = new View();
        $method = new ReflectionMethod($view, 'renderCssLayerOrder');

        $this->assertMatchesRegularExpression('#^<style[^>]*>@layer core, modules, theme;</style>$#', $method->invoke($view));
    }
}
