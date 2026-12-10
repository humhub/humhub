<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\widgets;

use humhub\helpers\Html;
use humhub\modules\like\assets\LikeVueAsset;
use humhub\widgets\VueComponent;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\InvalidConfigException;
use yii\helpers\Json;

class VueComponentTest extends HumHubDbTestCase
{
    public function testRendersKebabCaseTagWithScalarProps(): void
    {
        $html = VueComponent::widget([
            'name' => 'LikeButton',
            'props' => [
                'likeUrl' => '/like/like/like?recordId=1',
                'likeCount' => 3,
                'currentUserLiked' => true,
            ],
        ]);

        $this->assertStringContainsString('<like-button', $html);
        $this->assertStringContainsString('like-count="3"', $html);
        $this->assertStringContainsString('current-user-liked="true"', $html);
        $this->assertStringContainsString('</like-button>', $html);
    }

    public function testFalseBooleanIsRenderedAsStringFalse(): void
    {
        $html = VueComponent::widget([
            'name' => 'LikeButton',
            'props' => ['currentUserLiked' => false],
        ]);

        $this->assertStringContainsString('current-user-liked="false"', $html);
    }

    public function testConsecutiveCapitalsDeriveTheSameTagAsTheJsRuntime(): void
    {
        $html = VueComponent::widget(['name' => 'PDFViewer']);
        $this->assertStringContainsString('<pdf-viewer', $html);

        $html = VueComponent::widget(['name' => 'HButton']);
        $this->assertStringContainsString('<h-button', $html);
    }

    /**
     * The list the JS runtime, the build and the richtext bridge are tested against (vueTagNames.test.js).
     */
    public function testDerivesTheTagsOfTheSharedList(): void
    {
        $tagNames = Json::decode(file_get_contents(Yii::getAlias('@humhub/tests/js/support/vueTagNames.json')));

        $this->assertNotEmpty($tagNames);
        foreach ($tagNames as $name => $tag) {
            $this->assertSame($tag, VueComponent::toAttributeName($name), $name);
        }
    }

    public function testComplexPropsAreJsonEncodedIntoPropsAttribute(): void
    {
        $html = VueComponent::widget([
            'name' => 'TestList',
            'props' => ['items' => ['a', 'b']],
        ]);

        $expected = 'props="' . Html::encode(Json::encode(['items' => ['a', 'b']])) . '"';
        $this->assertStringContainsString($expected, $html);
    }

    public function testContentAndOptionsAreRendered(): void
    {
        $html = VueComponent::widget([
            'name' => 'LikeButton',
            'content' => '<span>loading</span>',
            'options' => ['id' => 'my-island', 'class' => 'test-class'],
        ]);

        $this->assertStringContainsString('<span>loading</span>', $html);
        $this->assertStringContainsString('id="my-island"', $html);
        $this->assertStringContainsString('class="test-class"', $html);
    }

    public function testRegistersTheAssetBundle(): void
    {
        VueComponent::widget([
            'name' => 'LikeButton',
            'assetBundle' => LikeVueAsset::class,
        ]);

        $this->assertArrayHasKey(LikeVueAsset::class, Yii::$app->view->assetBundles);
    }

    public function testPreloadsTheBundleOfTheComponent(): void
    {
        VueComponent::widget(['name' => 'LikeButton']);

        $this->assertMatchesRegularExpression('#href="[^"]+/js/humhub\.like\.vue\.js\?v=\w+" rel="modulepreload"#', implode("\n", Yii::$app->view->linkTags));
    }

    public function testSingleWordNameThrows(): void
    {
        $this->expectException(InvalidConfigException::class);
        VueComponent::widget(['name' => 'Badge']);
    }

    public function testNonPascalCaseNameThrows(): void
    {
        $this->expectException(InvalidConfigException::class);
        VueComponent::widget(['name' => 'like-button']);
    }

    public function testPropMappingToReservedClassAttributeThrows(): void
    {
        $this->expectException(InvalidConfigException::class);
        VueComponent::widget([
            'name' => 'LikeButton',
            'props' => ['class' => 'x'],
        ]);
    }

    public function testPropMappingToDataAttributeThrows(): void
    {
        $this->expectException(InvalidConfigException::class);
        VueComponent::widget([
            'name' => 'LikeButton',
            'props' => ['dataFoo' => 'x'],
        ]);
    }

    public function testScalarPropCollidingWithOptionsThrows(): void
    {
        $this->expectException(InvalidConfigException::class);
        VueComponent::widget([
            'name' => 'LikeButton',
            'props' => ['title' => 'a'],
            'options' => ['title' => 'b'],
        ]);
    }

    public function testPropNamedPropsThrows(): void
    {
        $this->expectException(InvalidConfigException::class);
        VueComponent::widget([
            'name' => 'LikeButton',
            'props' => ['props' => 'scalar'],
        ]);
    }

    public function testComplexPropsCollidingWithOptionsPropsThrows(): void
    {
        $this->expectException(InvalidConfigException::class);
        VueComponent::widget([
            'name' => 'LikeButton',
            'props' => ['items' => ['a', 'b']],
            'options' => ['props' => 'x'],
        ]);
    }
}
