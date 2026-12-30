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
