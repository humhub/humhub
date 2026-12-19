<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components\assets;

use humhub\assets\CoreApiAsset;
use humhub\assets\IntlMessageFormatAsset;
use humhub\modules\like\assets\LikeVueAsset;
use tests\codeception\_support\HumHubDbTestCase;

class AssetBundlePublishOptionsTest extends HumHubDbTestCase
{
    public function testModuleBundlesGetNoDefaultPublishOptions(): void
    {
        $bundle = new LikeVueAsset();
        $this->assertArrayNotHasKey('except', $bundle->publishOptions);
        $this->assertArrayNotHasKey('only', $bundle->publishOptions);
    }

    public function testCoreResourceBundleKeepsDefaultExcludes(): void
    {
        $bundle = new CoreApiAsset();
        $this->assertContains('scss/', $bundle->publishOptions['except']);
        $this->assertContains('js/richtext/', $bundle->publishOptions['except']);
        $this->assertNotContains('build/', $bundle->publishOptions['except']);
    }

    public function testExplicitPublishOptionsAreUntouched(): void
    {
        $bundle = new IntlMessageFormatAsset();
        $this->assertArrayNotHasKey('except', $bundle->publishOptions);
        $this->assertSame(['intl-messageformat.iife.js'], $bundle->publishOptions['only']);
    }
}
