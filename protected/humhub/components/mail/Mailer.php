<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components\mail;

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
    public $messageClass = 'humhub\components\mail\Message';

    /**
     * @var array of surpressed recipient e-mail addresses
     * @since 1.3
     */
    public $surpressedRecipients = ['david.roberts@example.com', 'sara.schuster@example.com'];

    /**
     * @var string|null Path for the sigining certificate. If provided emails will be digitally signed before sending.
     */
    public $signingCertificatePath = null;

    /**
     * @var string|null Path for the sigining certificate private key. If provided emails will be digitally signed before sending.
     */
    public $signingPrivateKeyPath = null;

    /**
     * @var string|null A passphrase of the private key (if any)
     */
    public $signingPrivateKeyPassphrase = null;

    /**
     * @var string|null Path for extra sigining certificates (i.e. intermidiate certificates).
     */
    public $signingExtraCertsPath = null;

    /**
     * @var int Bitwise operator options for openssl_pkcs7_sign()
     */
    public $signingOptions = PKCS7_DETACHED;

    /**
     * @var SMimeSigner|null
     */
    private $signer = null;

    /**
     * @inheritDoc
     */
    public function compose($view = null, array $params = [])
    {
        $message = parent::compose($view, $params);

        self::ensureHumHubDefaultFromValues($message);

        if ($this->signingCertificatePath !== null && $this->signingPrivateKeyPath !== null) {
            if ($this->signer === null) {
                $this->signer = new SMimeSigner(
                    $this->signingCertificatePath,
                    $this->signingPrivateKeyPath,
                    $this->signingPrivateKeyPassphrase,
                    $this->signingExtraCertsPath,
                    $this->signingOptions,
                );
            }
            $this->withSigner($this->signer);
        }

        return $message;
    }

    /**
     * @param MessageInterface $message
     *
     * @return void
     */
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
            if (count($address) == 0) {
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
