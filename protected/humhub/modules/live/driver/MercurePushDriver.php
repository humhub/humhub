<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\live\driver;

use humhub\modules\content\models\Content;
use humhub\modules\live\assets\LiveMercureAsset;
use humhub\modules\live\components\LiveEvent;
use humhub\modules\live\live\LegitimationChanged;
use humhub\modules\live\Module;
use humhub\modules\user\models\User;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mercure\Hub;
use Symfony\Component\Mercure\Jwt\FactoryTokenProvider;
use Symfony\Component\Mercure\Jwt\Grant;
use Symfony\Component\Mercure\Jwt\LcobucciFactory;
use Symfony\Component\Mercure\ProtocolVersion;
use Symfony\Component\Mercure\Update;
use yii\base\InvalidConfigException;
use Yii;
use yii\helpers\Url;

/**
 * Mercure Push driver for live events
 *
 * @since 1.18
 * @author Luke
 */
class MercurePushDriver extends BaseDriver
{
    private const MAX_TOPIC_PATTERN_BYTES = 4095;
    private const MAX_TOKEN_PATTERN_BYTES = 8192;

    /**
     * @var string Public hub URL the browser uses to subscribe (SSE).
     * Defaults to the public site address (`/.well-known/mercure`).
     */
    public string $hubUrl = '';

    /**
     * @var string Internal hub URL the server uses to publish updates (PHP -> hub).
     * Use this when the hub is co-located with the application and must be reached
     * over loopback instead of the public address — e.g. the official Docker image
     * runs an embedded hub, where this should point to `http://localhost/.well-known/mercure`
     * while {@see $hubUrl} keeps deriving from the (public) `SERVER_NAME` for the browser.
     * Defaults to {@see $hubUrl} when not set (single-URL setups behave as before).
     *
     * @since 1.19
     */
    public string $internalHubUrl = '';

    /** @since 1.20 The protocol spoken by the hub, either '1.0' or '0.x'. */
    public string $protocolVersion = '1.0';

    /** @since 1.20 Group subscriber topics on a dedicated Mercure 1.0 hub. */
    public bool $groupSubscriberTopics = false;

    /** @since 1.20 The trusted issuer ID, defaulting to the public hub URL's origin. */
    public string $issuer = '';

    /** @since 1.20 The token audience, defaulting to the public hub URL. */
    public string $resourceIdentifier = '';

    public string $jwtKeySubscriber = '';
    public string $jwtKeyPublisher = '';
    public string $topicPrefix = '/humhub/live/';
    public bool $verifySsl = true;

    /** @since 1.20 An optional CA bundle for the publisher's HTTPS connection. */
    public ?string $caFile = null;

    private ProtocolVersion $hubProtocol;

    protected ?Hub $hub = null;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if (empty($this->hubUrl)) {
            $this->hubUrl = Url::to('/.well-known/mercure', true);
        }

        if (empty($this->internalHubUrl)) {
            $this->internalHubUrl = $this->hubUrl;
        }

        if (empty($this->jwtKeyPublisher) || empty($this->jwtKeySubscriber)) {
            throw new InvalidConfigException('Mercure driver JWT keys are not specified.');
        }

        // A numeric environment value is decoded as 1.0 and coerced to the string '1'.
        if ($this->protocolVersion === '1') {
            $this->protocolVersion = ProtocolVersion::V1->value;
        }

        $this->hubProtocol = ProtocolVersion::tryFrom($this->protocolVersion)
            ?? throw new InvalidConfigException('Mercure protocolVersion must be 1.0 or 0.x.');

        if ($this->hubProtocol === ProtocolVersion::V1) {
            $parts = parse_url($this->hubUrl);
            if (!isset($parts['scheme'], $parts['host']) || !in_array($parts['scheme'], ['http', 'https'], true)) {
                throw new InvalidConfigException('Mercure hubUrl must be an absolute HTTP or HTTPS URL.');
            }
            $this->issuer = $this->issuer ?: $parts['scheme'] . '://' . $parts['host']
                . (isset($parts['port']) ? ':' . $parts['port'] : '');
            $this->resourceIdentifier = $this->resourceIdentifier ?: $this->hubUrl;
        }

        $factory = new LcobucciFactory($this->jwtKeyPublisher, jwtLifetime: 300, protocolVersion: $this->hubProtocol);
        $provider = new FactoryTokenProvider(
            $factory,
            [new Grant([Grant::ACTION_PUBLISH], ['*'])],
            $this->getAccessTokenClaims('humhub-live'),
        );
        $client = HttpClient::create([
            'verify_peer' => $this->verifySsl,
            'verify_host' => $this->verifySsl,
            'cafile' => $this->caFile,
        ]);

        $this->hub = new Hub($this->internalHubUrl, $provider, null, null, $client);
    }

    /**
     * @inheritdoc
     */
    public function send(LiveEvent $liveEvent)
    {
        $update = new Update(
            $this->topicPrefix . $liveEvent->visibility . '-' . $liveEvent->contentContainerId,
            json_encode($liveEvent->getData()),
            true,
        );
        $this->hub->publish($update);
    }

    /**
     * @inheritdoc
     */
    public function getJsConfig()
    {
        Yii::$app->view->registerAssetBundle(LiveMercureAsset::class);

        return [
            'type' => 'humhub.modules.live.mercure.MercureClient',
            'options' => [
                'url' => $this->hubUrl,
                'jwt' => $this->getSubscriberToken(),
                'tokenUrl' => Url::to(['/live/mercure/token']),
                'protocolVersion' => $this->protocolVersion,
            ],
        ];
    }

    /**
     * @since 1.20
     */
    public function getSubscriberToken(): string
    {
        return $this->generateJwtAuthorizationSubscriber();
    }

    protected function generateJwtAuthorizationSubscriber()
    {
        $user = Yii::$app->user->getIdentity();
        if ($user === null || Yii::$app->user->mustChangePassword()) {
            return '';
        }

        $topics = $this->getTopics();
        if ($topics === []) {
            return '';
        }

        $factory = new LcobucciFactory($this->jwtKeySubscriber, jwtLifetime: 300, protocolVersion: $this->hubProtocol);
        return $factory->create([new Grant([Grant::ACTION_SUBSCRIBE], $topics)], $this->getAccessTokenClaims($user->guid));
    }

    private function getAccessTokenClaims(string $subject): array
    {
        return $this->hubProtocol === ProtocolVersion::V1 ? [
            'iss' => $this->issuer,
            'aud' => $this->resourceIdentifier,
            'sub' => $subject,
            'client_id' => 'humhub-live',
        ] : [];
    }

    /**
     * @inheritdoc
     */
    public function onContentContainerLegitimationChanged(User $user, $legitimation = [])
    {
        $this->send(new LegitimationChanged([
            'contentContainerId' => $user->contentcontainer_id,
            'userId' => $user->id,
            'legitimation' => $legitimation,
        ]));
    }

    protected function getTopics(): array
    {
        if (Yii::$app->user->isGuest) {
            return [];
        }

        /** @var Module $liveModule */
        $liveModule = Yii::$app->getModule('live');
        $legitimation = $liveModule->getLegitimateContentContainerIds(Yii::$app->user->getIdentity());

        $topics = [];
        $patterns = [];
        $remainingPatternBytes = self::MAX_TOKEN_PATTERN_BYTES;
        // Only use URL-safe path prefixes that have no URL Pattern syntax or dot segments.
        $groupTopics = $this->groupSubscriberTopics && $this->hubProtocol === ProtocolVersion::V1
            && preg_match('~^/(?:[A-Za-z0-9_-]+/)+$~D', $this->topicPrefix);

        $topicSuffixes = [
            Content::VISIBILITY_OWNER => [
                Content::VISIBILITY_OWNER,
                Content::VISIBILITY_PUBLIC,
                Content::VISIBILITY_PRIVATE,
            ],
            Content::VISIBILITY_PRIVATE => [Content::VISIBILITY_PUBLIC, Content::VISIBILITY_PRIVATE],
            Content::VISIBILITY_PUBLIC => [Content::VISIBILITY_PUBLIC],
        ];

        foreach ($legitimation as $visibility => $containerIds) {
            $visibilitiesToAdd = $topicSuffixes[$visibility];
            if ($groupTopics && $visibility !== Content::VISIBILITY_OWNER) {
                $visibilityPattern = count($visibilitiesToAdd) === 1
                    ? (string)$visibilitiesToAdd[0]
                    : ':visibility(' . implode('|', $visibilitiesToAdd) . ')';
                $patternPrefix = $this->topicPrefix . $visibilityPattern . '-:id(';
                $containerIds = $this->groupContainerIds($containerIds, $patternPrefix, $patterns, $remainingPatternBytes);
            }

            foreach ($containerIds as $containerId) {
                foreach ($visibilitiesToAdd as $topicVisibility) {
                    $topics[] = $this->topicPrefix . $topicVisibility . '-' . $containerId;
                }
            }
        }

        return $patterns === [] ? $topics : ['exact' => $topics, 'urlpattern' => $patterns];
    }

    private function groupContainerIds(array $containerIds, string $prefix, array &$patterns, int &$remainingBytes): array
    {
        $exactIds = [];
        $pattern = $prefix;
        $overhead = strlen($prefix) + 1; // Closing parenthesis.

        foreach ($containerIds as $id) {
            $idString = (string)$id;
            if (!ctype_digit($idString)) {
                $exactIds[] = $id;
                continue;
            }

            $idBytes = strlen($idString);
            $limit = min(self::MAX_TOPIC_PATTERN_BYTES, $remainingBytes);
            if ($pattern !== $prefix && strlen($pattern) + $idBytes + 2 > $limit) {
                $patterns[] = $pattern . ')';
                $remainingBytes -= strlen($pattern) + 1;
                $pattern = $prefix;
                $limit = min(self::MAX_TOPIC_PATTERN_BYTES, $remainingBytes);
            }

            if ($overhead + $idBytes > $limit) {
                $exactIds[] = $id;
                continue;
            }

            $pattern .= ($pattern === $prefix ? '' : '|') . $idString;
        }

        if ($pattern !== $prefix) {
            $patterns[] = $pattern . ')';
            $remainingBytes -= strlen($pattern) + 1;
        }

        return $exactIds;
    }
}
