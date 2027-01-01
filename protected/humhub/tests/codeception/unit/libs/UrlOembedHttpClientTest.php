<?php

/*
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\libs;

use Codeception\Test\Unit;
use humhub\libs\UrlOembedHttpClient;
use Yii;

class UrlOembedHttpClientTest extends Unit
{
    private ?string $appName = null;

    protected function _before()
    {
        parent::_before();
        $this->appName = Yii::$app->name;
    }

    protected function _after()
    {
        Yii::$app->name = $this->appName;
        parent::_after();
    }

    public function testUserAgentIsApplicationName(): void
    {
        Yii::$app->name = 'My Network – Intranet';
        $this->assertSame('My Network – Intranet', $this->getUserAgent());
    }

    public function testUserAgentHasNoControlCharacters(): void
    {
        Yii::$app->name = "HumHub\r\nX-Injected: 1\r\n\r\nPUT /admin HTTP/1.1\tx\0";
        $this->assertSame('HumHub X-Injected: 1 PUT /admin HTTP/1.1 x', $this->getUserAgent());
    }

    public function testOnlyHttpProtocolsAreAllowedWithoutProxy(): void
    {
        Yii::$app->settings->set('proxyEnabled', false);

        $options = $this->getCurlOptions();

        $this->assertSame(CURLPROTO_HTTP | CURLPROTO_HTTPS, $options[CURLOPT_PROTOCOLS]);
        $this->assertSame(CURLPROTO_HTTP | CURLPROTO_HTTPS, $options[CURLOPT_REDIR_PROTOCOLS]);
        $this->assertArrayNotHasKey(CURLOPT_PROXY, $options);
    }

    public function testOnlyHttpProtocolsAreAllowedWithProxy(): void
    {
        Yii::$app->settings->set('proxyEnabled', true);
        Yii::$app->settings->set('proxyServer', 'proxy.example.com');
        Yii::$app->settings->set('proxyPort', 8080);

        try {
            $options = $this->getCurlOptions();
        } finally {
            Yii::$app->settings->delete('proxyEnabled');
            Yii::$app->settings->delete('proxyServer');
            Yii::$app->settings->delete('proxyPort');
        }

        $this->assertSame(CURLPROTO_HTTP | CURLPROTO_HTTPS, $options[CURLOPT_PROTOCOLS]);
        $this->assertSame(CURLPROTO_HTTP | CURLPROTO_HTTPS, $options[CURLOPT_REDIR_PROTOCOLS]);
        $this->assertSame('proxy.example.com', $options[CURLOPT_PROXY]);
    }

    public function testRedirectsAreLimited(): void
    {
        if (ini_get('open_basedir')) {
            $this->markTestSkipped('Redirects are not followed when open_basedir is set.');
        }

        $options = $this->getCurlOptions();

        $this->assertTrue($options[CURLOPT_FOLLOWLOCATION]);
        $this->assertSame(5, $options[CURLOPT_MAXREDIRS]);
    }

    public function testFileUrlIsNotRead(): void
    {
        Yii::$app->settings->set('proxyEnabled', false);
        $file = tempnam(sys_get_temp_dir(), 'oembed');
        file_put_contents($file, '{"type":"rich","html":"<p>local file</p>"}');

        try {
            $this->assertNull((new UrlOembedHttpClient())->fetchUrl('file://' . $file));
        } finally {
            unlink($file);
        }
    }

    private function getCurlOptions(): array
    {
        $client = new class extends UrlOembedHttpClient {
            public function getCurlOptionsForTest(): array
            {
                return $this->getCurlOptions();
            }
        };

        return $client->getCurlOptionsForTest();
    }

    private function getUserAgent(): string
    {
        $client = new class extends UrlOembedHttpClient {
            public function getUserAgentForTest(): string
            {
                return $this->getUserAgent();
            }
        };

        return $client->getUserAgentForTest();
    }
}
