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
    private const MAX_TOKEN_MATCHERS = 100;
    private const MAX_LEGACY_TOKEN_MATCHERS = 1000;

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
    public function init(): void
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

        return true;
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
    public function onContentContainerLegitimationChanged(User $user, $legitimation = []): void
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

        $topicSuffixes = [
            Content::VISIBILITY_OWNER => [
                Content::VISIBILITY_OWNER,
                Content::VISIBILITY_PUBLIC,
                Content::VISIBILITY_PRIVATE,
            ],
            Content::VISIBILITY_PRIVATE => [Content::VISIBILITY_PUBLIC, Content::VISIBILITY_PRIVATE],
            Content::VISIBILITY_PUBLIC => [Content::VISIBILITY_PUBLIC],
        ];

        // A container with broader access already includes every topic of the narrower visibility.
        // Process owner, membership/friendship and follow grants in that order.
        $seenIds = [];
        $containerIdsByVisibility = [];
        $allTopics = [];
        foreach ($topicSuffixes as $visibility => $visibilitiesToAdd) {
            $containerIds = array_values(array_diff(array_unique($legitimation[$visibility] ?? []), $seenIds));
            $seenIds = array_merge($seenIds, $containerIds);
            $containerIdsByVisibility[$visibility] = $containerIds;
            $allTopics = array_merge($allTopics, $this->getExactTopics($containerIds, $visibilitiesToAdd));
        }

        $matcherLimit = $this->hubProtocol === ProtocolVersion::V1
            ? self::MAX_TOKEN_MATCHERS
            : self::MAX_LEGACY_TOKEN_MATCHERS;
        if (count($allTopics) <= $matcherLimit) {
            return $allTopics;
        }

        // Only use URL-safe path prefixes that have no URL Pattern syntax or dot segments.
        if ($this->hubProtocol !== ProtocolVersion::V1 || !preg_match('~^/(?:[A-Za-z0-9_-]+/)+$~D', $this->topicPrefix)) {
            $this->warnAboutOmittedTopics(count($allTopics) - $matcherLimit);
            return array_slice($allTopics, 0, $matcherLimit);
        }

        $topics = [];
        $patterns = [];
        $remainingPatternBytes = self::MAX_TOKEN_PATTERN_BYTES;
        $groupedTopicCount = 0;
        foreach ($containerIdsByVisibility as $visibility => $containerIds) {
            $visibilitiesToAdd = $topicSuffixes[$visibility];
            $remainingMatchers = self::MAX_TOKEN_MATCHERS - count($topics) - count($patterns);
            if ($remainingMatchers === 0) {
                break;
            }

            if ($visibility !== Content::VISIBILITY_OWNER) {
                $visibilityPattern = count($visibilitiesToAdd) === 1
                    ? (string)$visibilitiesToAdd[0]
                    : ':visibility(' . implode('|', $visibilitiesToAdd) . ')';
                $patternPrefix = $this->topicPrefix . $visibilityPattern . '-:id(';
                $containerCount = count($containerIds);
                $containerIds = $this->groupContainerIds($containerIds, $patternPrefix, $patterns, $remainingPatternBytes, $remainingMatchers);
                $groupedTopicCount += ($containerCount - count($containerIds)) * count($visibilitiesToAdd);
            }

            $remainingMatchers = self::MAX_TOKEN_MATCHERS - count($topics) - count($patterns);
            $topics = array_merge($topics, array_slice($this->getExactTopics($containerIds, $visibilitiesToAdd), 0, $remainingMatchers));
        }

        $omittedTopics = count($allTopics) - $groupedTopicCount - count($topics);
        if ($omittedTopics > 0) {
            $this->warnAboutOmittedTopics($omittedTopics);
        }
        return $patterns === [] ? $topics : ['exact' => $topics, 'urlpattern' => $patterns];
    }

    private function getExactTopics(array $containerIds, array $visibilities): array
    {
        $topics = [];
        foreach ($containerIds as $containerId) {
            foreach ($visibilities as $visibility) {
                $topics[] = $this->topicPrefix . $visibility . '-' . $containerId;
            }
        }
        return $topics;
    }

    private function warnAboutOmittedTopics(int $count): void
    {
        $userId = Yii::$app->user->id;
        if (Yii::$app->cache->add([self::class, 'omittedTopics', $userId], true, 86400)) {
            Yii::warning("Mercure subscriber token for user $userId omitted $count topics due to hub limits.", __METHOD__);
        }
    }

    private function groupContainerIds(array $containerIds, string $prefix, array &$patterns, int &$remainingBytes, int $remainingMatchers): array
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
                --$remainingMatchers;
                $pattern = $prefix;
                $limit = min(self::MAX_TOPIC_PATTERN_BYTES, $remainingBytes);
            }

            if ($remainingMatchers === 0 || $overhead + $idBytes > $limit) {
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
