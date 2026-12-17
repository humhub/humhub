<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components\mail;

use humhub\components\InstallationState;
use humhub\components\mail\Message;
use humhub\interfaces\MailerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Crypto\SMimeSigner;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yii;
use yii\mail\MessageInterface;
use yii\symfonymailer\Logger;

/**
 * Mailer implements a mailer based on SymfonyMailer.
 *
 * @see \yii\symfonymailer\Mailer
 * @since 1.2
 * @author Luke
 */
class Mailer extends \yii\symfonymailer\Mailer implements MailerInterface
{
    /**
     * @inheritdoc
     */
    public $messageClass = Message::class;

    /**
     * @var array of surpressed recipient e-mail addresses
     * @since 1.3
     */
    public $surpressedRecipients = ['david.roberts@example.com', 'sara.schuster@example.com'];

    /**
     * @var string|null Path for the sigining certificate. If provided emails will be digitally signed before sending.
     */
    public $signingCertificatePath;

    /**
     * @var string|null Path for the sigining certificate private key. If provided emails will be digitally signed before sending.
     */
    public $signingPrivateKeyPath;

    /**
     * @var string|null A passphrase of the private key (if any)
     */
    public $signingPrivateKeyPassphrase;

    /**
     * @var string|null Path for extra sigining certificates (i.e. intermidiate certificates).
     */
    public $signingExtraCertsPath;

    /**
     * @var int Bitwise operator options for openssl_pkcs7_sign()
     */
    public $signingOptions = PKCS7_DETACHED;

    private ?SMimeSigner $signer = null;

    /**
     * @inheritDoc
     */
    public function compose($view = null, array $params = [])
    {
        $message = parent::compose($view, $params);

        self::ensureHumHubDefaultFromValues($message);

        if ($this->signingCertificatePath !== null && $this->signingPrivateKeyPath !== null) {
            $this->signer ??= new SMimeSigner(
                $this->signingCertificatePath,
                $this->signingPrivateKeyPath,
                $this->signingPrivateKeyPassphrase,
                $this->signingExtraCertsPath,
                $this->signingOptions,
            );
            $this->withSigner($this->signer);
        }

        return $message;
    }

    /**
     * @inheritdoc
     *
     * The views and the layout of a mail build absolute URLs from the Base URL ({@see runWithBaseUrl()}).
     */
    public function render($view, $params = [], $layout = false)
    {
        return static::runWithBaseUrl(fn() => parent::render($view, $params, $layout));
    }

    /**
     * Runs the callback while absolute URLs (e.g. `Url::to($route, true)`, `createAbsoluteUrl()`) start with the
     * "Base URL" of the general settings (scheme, host, port and path) instead of the host and path of the current
     * request, as in a mail sent by the queue. The host, base URL and script URL of the URL manager are restored
     * afterwards, also on an exception.
     *
     * Mail views and layouts are rendered this way. Use it for mail content built before
     * {@see compose()}, e.g. HTML rendered outside of the mail views; a single link can use
     * {@see \humhub\libs\SafeBaseUrl} instead.
     *
     * Without a Base URL (e.g. during the installation), the callback runs with the host of the request.
     *
     * @template T
     * @param callable(): T $callback
     * @return T the return value of the callback
     * @since 1.20
     */
    public static function runWithBaseUrl(callable $callback): mixed
    {
        $baseUrl = self::getBaseUrlParts();
        if ($baseUrl === null) {
            return $callback();
        }

        $urlManager = Yii::$app->getUrlManager();
        $previous = [$urlManager->getHostInfo(), $urlManager->getBaseUrl(), $urlManager->getScriptUrl()];
        [$hostInfo, $path] = $baseUrl;
        $urlManager->setHostInfo($hostInfo);
        // As the URL manager of console requests: the path of the Base URL, with the entry script of the request
        $urlManager->setBaseUrl($path);
        $urlManager->setScriptUrl($path . '/' . basename($previous[2] ?: 'index.php'));
        try {
            return $callback();
        } finally {
            $urlManager->setHostInfo($previous[0]);
            $urlManager->setBaseUrl($previous[1]);
            $urlManager->setScriptUrl($previous[2]);
        }
    }

    /**
     * @return array{string, string}|null scheme, host and port of the Base URL, e.g. `https://example.com:8443`,
     * and its path without trailing slash, e.g. `/community` or `''`
     */
    private static function getBaseUrlParts(): ?array
    {
        if (!Yii::$app->installationState->hasState(InstallationState::STATE_DATABASE_CREATED)) {
            return null;
        }

        $baseUrl = Yii::$app->settings->get('baseUrl');
        $parts = is_string($baseUrl) ? parse_url($baseUrl) : false;
        if (empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        return [
            $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : ''),
            rtrim($parts['path'] ?? '', '/'),
        ];
    }

    public static function ensureHumHubDefaultFromValues(MessageInterface $message): MessageInterface
    {
        // Set HumHub default from values
        if ($message->getFrom()) {
            return $message;
        }

        $message->setFrom([Yii::$app->settings->get('mailerSystemEmailAddress') => Yii::$app->settings->get('mailerSystemEmailName')]);
        if ($replyTo = Yii::$app->settings->get('mailerSystemEmailReplyTo')) {
            $message->setReplyTo($replyTo);
        }

        return $message;
    }

    /**
     * @inheritdoc
     */
    public function beforeSend($message)
    {
        $headers = $message->getSymfonyEmail()->getHeaders();

        if (!$headers->has('Auto-Submitted')) {
            $headers->addTextHeader('Auto-Submitted', 'auto-generated');
        }
        if (!$headers->has('Precedence')) {
            $headers->addTextHeader('Precedence', 'bulk');
        }
        if (!$headers->has('X-Auto-Response-Suppress')) {
            $headers->addTextHeader('X-Auto-Response-Suppress', 'All');
        }

        return parent::beforeSend($message);
    }

    /**
     * @inheritdoc
     * @param Message $message
     */
    public function sendMessage($message): bool
    {

        // Remove example e-mails
        $address = $message->getTo();

        if (is_array($address)) {
            foreach (array_keys($address) as $email) {
                if ($this->isRecipientSurpressed($email)) {
                    unset($address[$email]);
                }
            }
            if (count($address) === 0) {
                return true;
            }
            $message->setTo($address);
        } elseif ($this->isRecipientSurpressed($address)) {
            return true;
        }

        return parent::sendMessage($message);
    }

    private function isRecipientSurpressed($email): bool
    {
        $email = strtolower((string) $email);

        foreach ($this->surpressedRecipients as $surpressed) {
            if (str_contains($email, (string) $surpressed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function setTransport($transport): void
    {
        try {
            if (is_array($transport) && isset($transport['dsn'])) {
                if (array_key_exists('enableMailerLogging', $transport)) {
                    $this->enableMailerLogging = $transport['enableMailerLogging'];
                }
                $transport = $this->createDsnTransport($transport['dsn']);
            }
            parent::setTransport($transport);
        } catch (\Exception $ex) {
            Yii::error('Could not set mailer transport: ' . $ex->getMessage(), 'base');
        }
    }

    /**
     * Unlike the parent, hands the transport factories an HTTP client, which the
     * Microsoft Graph transport (`microsoftgraph+api://`) requires, and passes them
     * as an array, so `failover(…)` and `roundrobin(…)` DSNs work.
     */
    private function createDsnTransport(string $dsn): TransportInterface
    {
        $factories = Transport::getDefaultFactories(
            null,
            $this->createHttpClient(),
            $this->enableMailerLogging ? new Logger() : null,
        );

        return (new Transport(iterator_to_array($factories, false)))->fromString($dsn);
    }

    /**
     * @since 1.20
     */
    protected function createHttpClient(): HttpClientInterface
    {
        return HttpClient::create();
    }
}
