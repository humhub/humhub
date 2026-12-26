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
use Yii;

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

    /**
     * @dataProvider statusMessages
     */
    public function testStatusMessageCannotBreakOutOfInlineScript(string $message): void
    {
        // Without the layout addons of a full page
        Yii::$app->request->headers->set('X-Requested-With', 'XMLHttpRequest');

        $view = new View();
        $view->error($message);
        $html = $view->renderAjaxContent('');

        $this->assertSame(1, preg_match('/humhub\.modules\.ui\.status\.error\((".*?")\)/', $html, $matches));
        // No character that is special in HTML may reach the inline script
        $this->assertDoesNotMatchRegularExpression('/[<>&\']/', $matches[1]);
        $this->assertSame($message, json_decode($matches[1], false, 512, JSON_THROW_ON_ERROR));
    }

    public static function statusMessages(): array
    {
        return [
            'closing script tag' => ['</script><script src=//example.com/f.js></script>'],
            'JavaScript escape sequences' => ['\x3cscript src=//example.com/f.js\x3e\x3c/script\x3e'],
            'quotes and line break' => ["Folder \"it's\" \n moved & renamed"],
        ];
    }
}
