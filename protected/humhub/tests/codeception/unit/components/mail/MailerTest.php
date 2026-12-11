<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components\mail;

use humhub\components\mail\Mailer;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\Bridge\MicrosoftGraph\Transport\MicrosoftGraphApiTransport;
use Symfony\Component\Mailer\Transport\FailoverTransport;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use tests\codeception\_support\HumHubDbTestCase;

class MailerTest extends HumHubDbTestCase
{
    private const GRAPH_DSN = 'microsoftgraph+api://client-id:client-secret@default?tenantId=tenant-id&noSave=true';

    protected $fixtureConfig = ['default'];

    public function testMicrosoftGraphDsnCreatesGraphTransport(): void
    {
        $mailer = new Mailer(['transport' => ['dsn' => self::GRAPH_DSN]]);

        $this->assertInstanceOf(MicrosoftGraphApiTransport::class, $mailer->getTransport());
    }

    public function testFailoverDsnCreatesFailoverTransport(): void
    {
        $mailer = new Mailer(['transport' => ['dsn' => 'failover(null://null smtp://localhost)']]);

        $this->assertInstanceOf(FailoverTransport::class, $mailer->getTransport());
    }

    public function testMailIsSentThroughMicrosoftGraph(): void
    {
        $requests = [];
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests): \Symfony\Component\HttpClient\Response\MockResponse {
            $requests[] = ['method' => $method, 'url' => $url, 'options' => $options];

            return count($requests) === 1
                ? new MockResponse(json_encode(['access_token' => 'graph-token', 'expires_in' => 3600]))
                : new MockResponse('', ['http_code' => 202]);
        });

        $mailer = new class ($client, ['transport' => ['dsn' => self::GRAPH_DSN]]) extends Mailer {
            public function __construct(private readonly HttpClientInterface $client, array $config = [])
            {
                parent::__construct($config);
            }

            protected function createHttpClient(): HttpClientInterface
            {
                return $this->client;
            }
        };

        $message = $mailer->compose()
            ->setTo('user@example.org')
            ->setSubject('Hello')
            ->setTextBody('Hello');

        $this->assertTrue($mailer->send($message));
        $this->assertCount(2, $requests);

        [$token, $send] = $requests;
        $this->assertSame('https://login.microsoftonline.com/tenant-id/oauth2/v2.0/token', $token['url']);
        $this->assertStringContainsString('grant_type=client_credentials', $token['options']['body']);
        $this->assertStringContainsString('client_id=client-id', $token['options']['body']);

        // The system e-mail address from the settings is the mailbox Graph sends from
        $this->assertSame('POST', $send['method']);
        $this->assertSame('https://graph.microsoft.com/v1.0/users/social@example.com/sendMail', $send['url']);
        $this->assertContains('Authorization: Bearer graph-token', $send['options']['headers']);

        $payload = json_decode($send['options']['body'], true);
        $this->assertSame('social@example.com', $payload['message']['from']['emailAddress']['address']);
        $this->assertSame('user@example.org', $payload['message']['toRecipients'][0]['emailAddress']['address']);
        $this->assertFalse($payload['saveToSentItems']);
    }
}
