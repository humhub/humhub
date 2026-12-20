<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components;

use humhub\assets\OpenSansAsset;
use humhub\components\View;
use tests\codeception\_support\HumHubDbTestCase;

class ViewTest extends HumHubDbTestCase
{
    public function testPreloadFilesAreKeptOnceForRepeatedlyRegisteredBundle(): void
    {
        $view = new class extends View {
            public static function getPreload(): array
            {
                return static::$preload;
            }
        };

        $view->registerAssetBundle(OpenSansAsset::class);
        $preload = $view::getPreload();
        $this->assertNotEmpty(array_intersect((new OpenSansAsset())->preload, $preload));

        $view->registerAssetBundle(OpenSansAsset::class);
        (new View())->registerAssetBundle(OpenSansAsset::class);

        $this->assertSame($preload, $view::getPreload());
    }
}
