<?php

declare(strict_types=1);

namespace humhub\tests\codeception\unit\models;

use humhub\models\UrlOembed;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\web\View;

class UrlOembedTest extends HumHubDbTestCase
{
    public $fixtureConfig = ['default'];

    public function _before(): void
    {
        parent::_before();
        UrlOembedMock::setClient(new UrlOembedClientMock());
        UrlOembedMock::setProviders([
            'Test.de' => [
                'pattern' => '/test\.de/',
                'endpoint' => UrlOembedMock::TEST_PROVIDER_URL_PREFIX . '%url%',
            ],
        ]);
        UrlOembedMock::flush();
    }

    public function testProviderUrl(): void
    {
        $oembed = new UrlOembedMock(['url' => UrlOembedMock::TEST_VIDEO_URL_A]);
        $this->assertSame(UrlOembedMock::TEST_PROVIDER_URL_PREFIX . urlencode(UrlOembedMock::TEST_VIDEO_URL_A), $oembed->getProviderUrl());
    }

    public function testInvalidProviderUrl(): void
    {
        $oembed = new UrlOembed(['url' => 'https://www.youtube.com']);
        $this->assertNull($oembed->getProviderUrl());
    }

    public function testHasOEmbedSupport(): void
    {
        $this->assertTrue(UrlOembed::hasOEmbedSupport(UrlOembedMock::TEST_VIDEO_URL_A));
        $this->assertFalse(UrlOembed::hasOEmbedSupport('https://www.youtube.com'));
    }

    public function testFetchValidUrl(): void
    {
        $result = UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A);
        $this->assertNotNull($result);
        $this->assertStringContainsString(UrlOembedMock::TEST_VIDEO_A_PREVIEW, $result);
        $this->assertEquals(1, $this->getOembedRecordCount());
    }

    public function testFetchInvalidUrl(): void
    {
        $result = UrlOembedMock::getOEmbed('https://www.youtube.com');
        $this->assertNull($result);
        $this->assertEquals(0, $this->getOembedRecordCount());
    }

    public function testGetOembedFetchLimit(): void
    {
        UrlOembedMock::$maxUrlFetchLimit = 3;
        UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=1');
        UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=2');
        UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=3');

        UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=4');
        UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=5');
        UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=6');

        $this->assertEquals(3, UrlOembedMock::getFetchUrlCount());
        $this->assertEquals(3, $this->getOembedRecordCount());

        $this->assertTrue(UrlOembedMock::isCached(UrlOembedMock::TEST_VIDEO_URL_A . '&a=1'));
        $this->assertTrue(UrlOembedMock::isCached(UrlOembedMock::TEST_VIDEO_URL_A . '&a=2'));
        $this->assertTrue(UrlOembedMock::isCached(UrlOembedMock::TEST_VIDEO_URL_A . '&a=3'));

        $this->assertFalse(UrlOembedMock::isCached(UrlOembedMock::TEST_VIDEO_URL_A . '&a=4'));
        $this->assertFalse(UrlOembedMock::isCached(UrlOembedMock::TEST_VIDEO_URL_A . '&a=5'));
        $this->assertFalse(UrlOembedMock::isCached(UrlOembedMock::TEST_VIDEO_URL_A . '&a=6'));
    }

    public function testPreloadFetchLimit(): void
    {
        UrlOembedMock::$maxUrlFetchLimit = 3;

        $text = UrlOembedMock::TEST_VIDEO_URL_A . '&a=1 '
            . UrlOembedMock::TEST_VIDEO_URL_A . '&a=2 '
            . UrlOembedMock::TEST_VIDEO_URL_A . '&a=3 '
            . UrlOembedMock::TEST_VIDEO_URL_A . '&a=4 '
            . UrlOembedMock::TEST_VIDEO_URL_A . '&a=5 '
            . UrlOembedMock::TEST_VIDEO_URL_A . '&a=6 ';

        UrlOembedMock::preload($text);
        $this->assertEquals(3, UrlOembedMock::getFetchUrlCount());
    }

    public function testUrlLoadException(): void
    {
        UrlOembedMock::$maxUrlFetchLimit = 6;

        $text = UrlOembedMock::TEST_VIDEO_URL_A . '&a=1 '
            . UrlOembedMock::TEST_VIDEO_URL_A . '&a=2 '
            . UrlOembedMock::TEST_VIDEO_URL_A . '&a=3 '
            . UrlOembedMock::TEST_VIDEO_URL_A . '&a=4 '
            . UrlOembedMock::TEST_VIDEO_URL_A . '&a=5 '
            . UrlOembedMock::TEST_VIDEO_URL_A . '&a=6 ';

        UrlOembedMock::preload($text);

        $this->assertNotNull(UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=1'));
        $this->assertNotNull(UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=2'));
        $this->assertNotNull(UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=3'));

        $this->assertEquals(6, $this->getOembedRecordCount());
        $this->assertEquals(6, UrlOembedMock::getFetchUrlCount());

        UrlOembedMock::$maxUrlLoadLimit = 2;

        UrlOembedMock::flush();

        $this->assertNotNull(UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=1'));
        $this->assertNotNull(UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=2'));
        $this->assertNull(UrlOembedMock::getOEmbed(UrlOembedMock::TEST_VIDEO_URL_A . '&a=3'));

        $this->assertEquals(2, UrlOembedMock::getFetchLoadCount());
    }

    public function testConfirmationContentEncodesUrl(): void
    {
        $url = 'https:youtube.com<script>alert(1)</script>';
        $html = UrlOembedMock::buildConfirmationContent($url);

        // The requested url is attacker controllable and must be rendered inert
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    private function getOembedRecordCount()
    {
        return UrlOembedMock::find()->count();
    }

    public function testScriptAttributesOfPreviewAreKeptApart(): void
    {
        $url = UrlOembedMock::TEST_VIDEO_URL_A;
        $record = new UrlOembed(['url' => $url]);
        $record->preview = '<div>Preview</div><script src="https://www.test.de/embed.js?a=1&amp;b=2" async'
            . ' data-title="x&quot; onload=&quot;alert(1)" onerror="alert(2)">init();</script>';
        $this->assertTrue($record->save());
        UrlOembedMock::flush();

        Yii::$app->view->js = [];
        $result = UrlOembedMock::getOEmbed($url, true);
        $this->assertStringNotContainsString('<script', $result);

        $js = implode("\n", Yii::$app->view->js[View::POS_READY] ?? []);
        $this->assertSame(1, preg_match('/const attrs = (\{.*?\});/', $js, $matches), $js);
        $attrs = json_decode($matches[1], true);

        $this->assertSame('https://www.test.de/embed.js?a=1&b=2', $attrs['src']);
        $this->assertSame('', $attrs['async']);
        $this->assertSame('x" onload="alert(1)', $attrs['data-title']);
        $this->assertArrayNotHasKey('onload', $attrs);
        $this->assertArrayNotHasKey('onerror', $attrs);
    }

    public function testRestrictAllowedDomains(): void
    {
        $this->becomeUser('User1');

        UrlOembed::saveAllowedDomain('a.com');
        UrlOembed::saveAllowedDomain('b.com');
        UrlOembed::saveAllowedDomain('c.com');

        // Unknown domains must not be added
        UrlOembed::restrictAllowedDomains(['a.com', 'c.com', 'new.com']);
        $this->assertEquals(['a.com', 'c.com'], UrlOembed::getAllowedDomains());

        UrlOembed::restrictAllowedDomains([]);
        $this->assertEquals([], UrlOembed::getAllowedDomains());
    }
}
