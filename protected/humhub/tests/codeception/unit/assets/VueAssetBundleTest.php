<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\assets;

use humhub\components\assets\VueAssetBundle;
use humhub\components\View;
use humhub\modules\activity\assets\ActivityVueAsset;
use humhub\modules\comment\assets\CommentVueAsset;
use humhub\modules\content\assets\ContentVueAsset;
use humhub\modules\file\assets\FileVueAsset;
use humhub\modules\friendship\assets\FriendshipVueAsset;
use humhub\modules\like\assets\LikeVueAsset;
use humhub\modules\notification\assets\NotificationVueAsset;
use humhub\modules\space\assets\SpaceVueAsset;
use humhub\modules\user\assets\UserVueAsset;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\InvalidConfigException;

class VueAssetBundleTest extends HumHubDbTestCase
{
    public function testDerivesSourcePathAndArtifactFromTheModuleTheClassBelongsTo()
    {
        // Nothing is declared: the class lives in humhub\modules\comment\assets, that is enough.
        $bundle = new CommentVueAsset();

        $this->assertSame(Yii::getAlias('@comment/resources'), $bundle->sourcePath);
        $this->assertSame(['js/vue/humhub.comment.vue.js'], $bundle->js);
        $this->assertSame('module', $bundle->jsOptions['type']);
    }

    public function testRefusesABundleOutsideEveryModuleNamespace()
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('belongs to no registered module');

        // Named `humhub\components\assets\VueAssetBundle@anonymous…` - core, not a module.
        new class extends VueAssetBundle {
        };
    }

    /**
     * An ES module is one module per URL: the script tag names it as the runtime's loader does, with the version of
     * the build instead of the timestamp.
     */
    public function testRegistersTheBundleWithTheVersionOfTheBuild()
    {
        $view = new View();
        LikeVueAsset::register($view);
        $view->getAssetManager()->getBundle(LikeVueAsset::class)->registerAssetFiles($view);

        $scripts = implode("\n", array_merge(...array_values($view->jsFiles)));
        $version = \humhub\components\VueRuntime::readManifest('@like/resources')['version'];
        $this->assertMatchesRegularExpression('#<script type="module" src="[^"?]+/js/vue/humhub\.like\.vue\.js\?v=' . $version . '"#', $scripts);
    }

    /**
     * Every core module shipping Vue components is built on the base class, is attributed to its module without
     * declaring it, and its committed artifacts exist — see `grunt build-vue --module=all`.
     */
    public function testEveryCoreModuleBundleShipsItsArtifacts()
    {
        $bundles = [
            'activity' => ActivityVueAsset::class,
            'comment' => CommentVueAsset::class,
            'content' => ContentVueAsset::class,
            'file' => FileVueAsset::class,
            'friendship' => FriendshipVueAsset::class,
            'like' => LikeVueAsset::class,
            'notification' => NotificationVueAsset::class,
            'space' => SpaceVueAsset::class,
            'user' => UserVueAsset::class,
        ];

        foreach ($bundles as $moduleId => $class) {
            $bundle = new $class();
            $this->assertInstanceOf(VueAssetBundle::class, $bundle, $class);
            $this->assertSame(Yii::getAlias('@' . $moduleId . '/resources'), $bundle->sourcePath, $class);
            $this->assertSame(['js/vue/humhub.' . $moduleId . '.vue.js'], $bundle->js, $class);

            $artifact = $bundle->sourcePath . '/' . $bundle->js[0];
            $this->assertFileExists($artifact, $class);
            $this->assertFileExists($artifact . '.map', $class);
            $this->assertFileExists($bundle->sourcePath . '/js/vue/manifest.json', $class);
            // One file per module
            $this->assertDirectoryDoesNotExist($bundle->sourcePath . '/js/vue/chunks', $class);
        }
    }
}
