<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components\mail;

use humhub\components\mail\Mailer;
use humhub\helpers\Html;
use humhub\libs\SafeBaseUrl;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\Bridge\MicrosoftGraph\Transport\MicrosoftGraphApiTransport;
use Symfony\Component\Mailer\Transport\FailoverTransport;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\ViewNotFoundException;
use yii\helpers\Url;

class MailerTest extends HumHubDbTestCase
{
    private const GRAPH_DSN = 'microsoftgraph+api://client-id:client-secret@default?tenantId=tenant-id&noSave=true';

    /**
     * The "Base URL" of the unit test configuration
     */
    private const BASE_URL = 'http://localhost';

    /**
     * Another host the installation answers to, e.g. the one a request names
     */
    private const OTHER_HOST = 'http://other-host.example';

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
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests): MockResponse {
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

    public function testMailViewsLinkToTheBaseUrl(): void
    {
        Yii::$app->urlManager->setHostInfo(self::OTHER_HOST);
        Yii::$app->view->params['showUnsubscribe'] = true;

        $mailer = new Mailer(['viewPath' => '@humhub/views/mail']);
        $html = $mailer->compose('@humhub/views/mail/TextOnly', ['message' => 'Hello'])->getSymfonyEmail()->getHtmlBody();
        $text = $mailer->render('@humhub/views/mail/TextOnly', ['message' => 'Hello'], $mailer->textLayout);
        unset(Yii::$app->view->params['showUnsubscribe']);

        // The home link of the header and the "Unsubscribe" link of the footer
        $this->assertStringContainsString('href="' . self::BASE_URL . '/', $html);
        $this->assertStringContainsString(Html::encode(SafeBaseUrl::to(['/notification/user'], true)), $html);
        $this->assertStringContainsString('Unsubscribe: ' . SafeBaseUrl::to(['/notification/user'], true), $text);
        $this->assertStringNotContainsString('other-host.example', $html);
        $this->assertStringNotContainsString('other-host.example', $text);

        // The request's host is back for the pages
        $this->assertSame(self::OTHER_HOST, Yii::$app->urlManager->getHostInfo());
    }

    public function testRunWithBaseUrl(): void
    {
        Yii::$app->urlManager->setHostInfo(self::OTHER_HOST);

        $url = Mailer::runWithBaseUrl(fn(): string => Url::to(['/dashboard/dashboard'], true));

        $this->assertStringStartsWith(self::BASE_URL . '/', $url);
        $this->assertSame(self::OTHER_HOST, Yii::$app->urlManager->getHostInfo());
    }

    public function testRunWithBaseUrlRestoresTheHostOnExceptions(): void
    {
        Yii::$app->urlManager->setHostInfo(self::OTHER_HOST);

        try {
            (new Mailer(['viewPath' => '@humhub/views/mail']))->compose('@humhub/views/mail/does-not-exist');
            $this->fail('The view does not exist');
        } catch (ViewNotFoundException) {
        }

        $this->assertSame(self::OTHER_HOST, Yii::$app->urlManager->getHostInfo());
    }

    public function testRunWithBaseUrlNests(): void
    {
        Yii::$app->urlManager->setHostInfo(self::OTHER_HOST);

        $hosts = Mailer::runWithBaseUrl(fn(): array => [
            Mailer::runWithBaseUrl(fn(): string => Yii::$app->urlManager->getHostInfo()),
            Yii::$app->urlManager->getHostInfo(),
        ]);

        $this->assertSame([self::BASE_URL, self::BASE_URL], $hosts);
        $this->assertSame(self::OTHER_HOST, Yii::$app->urlManager->getHostInfo());
    }

    public function testRunWithBaseUrlKeepsTheHostWithoutBaseUrl(): void
    {
        Yii::$app->params['fixed-settings']['base']['baseUrl'] = '';
        Yii::$app->urlManager->setHostInfo(self::OTHER_HOST);

        $this->assertSame(self::OTHER_HOST, Mailer::runWithBaseUrl(fn(): string => Yii::$app->urlManager->getHostInfo()));
    }

    public function testRunWithBaseUrlUsesSchemeHostAndPortOfTheBaseUrl(): void
    {
        Yii::$app->params['fixed-settings']['base']['baseUrl'] = 'https://example.com:8443/humhub/';
        Yii::$app->urlManager->setHostInfo(self::OTHER_HOST);

        $this->assertSame('https://example.com:8443', Mailer::runWithBaseUrl(fn(): string => Yii::$app->urlManager->getHostInfo()));
    }

    public function testRunWithBaseUrlUsesThePathOfTheBaseUrl(): void
    {
        // E.g. behind a proxy that serves the installation under /community but forwards the requests without it
        Yii::$app->params['fixed-settings']['base']['baseUrl'] = 'https://example.com:8443/community/';
        $urlManager = Yii::$app->urlManager;
        $urlManager->setHostInfo(self::OTHER_HOST);
        $urlManager->setBaseUrl('');
        $urlManager->setScriptUrl('/index.php');

        $url = Mailer::runWithBaseUrl(fn(): string => Url::to(['/dashboard/dashboard'], true));

        $this->assertStringStartsWith('https://example.com:8443/community/', $url);
        $this->assertSame(
            [self::OTHER_HOST, '', '/index.php'],
            [$urlManager->getHostInfo(), $urlManager->getBaseUrl(), $urlManager->getScriptUrl()],
        );
    }
}
