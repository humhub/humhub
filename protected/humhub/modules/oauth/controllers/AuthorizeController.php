<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\components\psr\HttpFactory;
use humhub\components\psr\ResponseBridge;
use humhub\components\psr\ServerRequestFactory;
use humhub\modules\oauth\components\AuthorizationServerFactory;
use humhub\modules\oauth\components\ScopeRegistry;
use humhub\modules\oauth\entities\ClientEntity;
use humhub\modules\oauth\entities\ScopeEntity;
use humhub\modules\oauth\entities\UserEntity;
use humhub\modules\oauth\models\Client;
use humhub\modules\oauth\models\Grant;
use humhub\modules\oauth\notifications\GrantCreatedNotification;
use humhub\modules\oauth\repositories\ClientRepository;
use humhub\modules\oauth\services\GrantService;
use humhub\modules\user\components\SudoFilter;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * The authorization endpoint: a regular web route, so login (any method), gates and consent
 * run in the browser before a code is issued.
 *
 * @since 1.20
 */
class AuthorizeController extends Controller
{
    private const SESSION_KEY = 'oauth.authRequests';

    /**
     * Pending consent requests kept per session, the oldest are dropped.
     */
    private const MAX_PENDING_REQUESTS = 5;

    /**
     * @inheritdoc
     */
    public $layout = '@humhub/modules/user/views/layouts/main';

    private ?AuthorizationServer $server = null;

    /**
     * The validated request of a GET, or its error response; the sudo filter needs it before the action.
     */
    private AuthorizationRequestInterface|Response|null $validated = null;

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [[ControllerAccess::RULE_LOGGED_IN_ONLY]];
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        // A grant is as strong as a personal access token: authorizing an app asks for the sudo mode
        return array_merge(parent::behaviors(), [
            'sudo' => ['class' => SudoFilter::class, 'when' => fn() => $this->needsSudoMode()],
        ]);
    }

    public function actionIndex()
    {
        if (Yii::$app->user->getImpersonation()->isActive()) {
            throw new ForbiddenHttpException(Yii::t('OauthModule.base', 'Apps cannot be authorized while impersonating a user.'));
        }

        if (Yii::$app->request->isPost) {
            return $this->decide();
        }

        $authRequest = $this->validatedRequest();
        if ($authRequest instanceof Response) {
            return $authRequest;
        }

        $client = $this->clientOf($authRequest);
        if (!(new GrantService())->isClientAvailableTo($client, Yii::$app->user->getIdentity())) {
            throw new ForbiddenHttpException(Yii::t('OauthModule.base', 'You have no access to {name}. Please contact an administrator.', [
                'name' => $client->name,
            ]));
        }

        // The consent is asked once: a sign-in within a grant that holds the scopes continues it. Not for a public
        // client, anybody could pose as it (RFC 8252, section 8.6), the user confirms every sign-in.
        $skipConsent = $client->type === Client::TYPE_ADMIN && $client->skip_consent;
        if ($skipConsent || ($client->isConfidential() && $this->findCoveringGrant($authRequest) !== null)) {
            return $this->complete($authRequest, true);
        }

        $requestId = Yii::$app->security->generateRandomString(32);
        $pending = $this->pendingRequests();
        $pending[$requestId] = ['userId' => (int)Yii::$app->user->id, 'request' => $authRequest];
        Yii::$app->session->set(self::SESSION_KEY, array_slice($pending, -self::MAX_PENDING_REQUESTS, null, true));

        return $this->render('index', [
            'client' => $client,
            'scopes' => array_map([ScopeRegistry::class, 'get'], $this->scopeIdsOf($authRequest)),
            'redirectHost' => $this->describeRedirect($this->redirectUri($authRequest)),
            'requestId' => $requestId,
        ]);
    }

    private function decide(): Response
    {
        $requestId = Yii::$app->request->post('request');
        $pending = $this->pendingRequests();
        $stored = is_string($requestId) ? ($pending[$requestId] ?? null) : null;
        if ($stored !== null) {
            unset($pending[$requestId]);
            Yii::$app->session->set(self::SESSION_KEY, $pending);
        }

        $authRequest = is_array($stored) ? ($stored['request'] ?? null) : null;
        if (!$authRequest instanceof AuthorizationRequestInterface || (int)($stored['userId'] ?? 0) !== (int)Yii::$app->user->id) {
            throw new BadRequestHttpException(Yii::t('OauthModule.base', 'The authorization request has expired. Please start again.'));
        }

        return $this->complete($authRequest, Yii::$app->request->post('decision') === 'allow');
    }

    private function complete(AuthorizationRequestInterface $authRequest, bool $approved): Response
    {
        $userEntity = new UserEntity('');

        if ($approved) {
            /** @var ClientEntity $clientEntity */
            $clientEntity = $authRequest->getClient();
            $user = Yii::$app->user->getIdentity();
            $service = new GrantService();

            // The client may have been disabled or changed since the request was validated
            $client = (new ClientRepository())->findUsableClient($clientEntity->getIdentifier());
            if ($client === null || !$service->isClientAvailableTo($client, $user)) {
                return $this->redirectWithError($authRequest, 'access_denied');
            }

            // A user holds one grant per admin client: a later sign-in continues it, with any new scopes added
            $grant = $service->findReusableGrant($user, $client);
            if ($grant !== null) {
                $service->addScopes($grant, $this->scopeIdsOf($authRequest));
            } else {
                $grant = $service->createOAuthGrant($user, $client, $this->scopeIdsOf($authRequest));

                // Signing in to the app is the user's own routine, anything else is worth a notice
                if ($client->type !== Client::TYPE_SYSTEM) {
                    GrantCreatedNotification::send($user, payload: ['type' => 'oauth', 'name' => $client->name], dedupe: false);
                }
            }
            $userEntity = new UserEntity($grant->guid);
        }

        $authRequest->setUser($userEntity);
        $authRequest->setAuthorizationApproved($approved);

        $response = HttpFactory::instance()->createResponse();
        try {
            $response = $this->server()->completeAuthorizationRequest($authRequest, $response);
        } catch (OAuthServerException $e) {
            $response = $e->generateHttpResponse($response);
        }

        return ResponseBridge::toYii($response, Yii::$app->response);
    }

    private function pendingRequests(): array
    {
        $pending = Yii::$app->session->get(self::SESSION_KEY);
        return is_array($pending) ? $pending : [];
    }

    private function server(): AuthorizationServer
    {
        return $this->server ??= AuthorizationServerFactory::createAuthorizationServer();
    }

    /**
     * The request of this GET, validated, with its scopes reduced to what the client may get; or the error response.
     */
    private function validatedRequest(): AuthorizationRequestInterface|Response
    {
        if ($this->validated !== null) {
            return $this->validated;
        }

        try {
            $authRequest = $this->server()->validateAuthorizationRequest(ServerRequestFactory::fromYii(Yii::$app->request));
        } catch (OAuthServerException $e) {
            return $this->validated = $this->errorResponse($e);
        }

        // Only S256: league would also accept `plain`, which is the default without a method
        if ($authRequest->getCodeChallenge() !== null && $authRequest->getCodeChallengeMethod() !== 'S256') {
            return $this->validated = $this->redirectWithError($authRequest, 'invalid_request');
        }

        $scopeIds = $this->grantableScopes($authRequest, $this->clientOf($authRequest));
        if ($scopeIds === []) {
            return $this->validated = $this->redirectWithError($authRequest, 'invalid_scope');
        }
        $authRequest->setScopes(array_map(static fn(string $id) => new ScopeEntity($id), $scopeIds));

        return $this->validated = $authRequest;
    }

    /**
     * Whether the request asks for the sudo mode: unless a confidential client signs in within a grant that holds the
     * scopes. That creates nothing new, and its code is of no use without the client's secret; the code of a public
     * client is.
     */
    private function needsSudoMode(): bool
    {
        if (Yii::$app->request->isPost) {
            $requestId = Yii::$app->request->post('request');
            $stored = is_string($requestId) ? ($this->pendingRequests()[$requestId] ?? null) : null;
            $authRequest = is_array($stored) && (int)($stored['userId'] ?? 0) === (int)Yii::$app->user->id ? ($stored['request'] ?? null) : null;
        } else {
            $authRequest = $this->validatedRequest();
        }

        // Without a valid request, or a client the user may not use, nothing is created: the action answers it
        if (!$authRequest instanceof AuthorizationRequestInterface
            || !(new GrantService())->isClientAvailableTo($this->clientOf($authRequest), Yii::$app->user->getIdentity())) {
            return false;
        }

        return !$this->clientOf($authRequest)->isConfidential() || $this->findCoveringGrant($authRequest) === null;
    }

    /**
     * The user's grant for the client of the request, if it holds every scope of the request.
     */
    private function findCoveringGrant(AuthorizationRequestInterface $authRequest): ?Grant
    {
        $service = new GrantService();
        $grant = $service->findReusableGrant(Yii::$app->user->getIdentity(), $this->clientOf($authRequest));

        return $grant !== null && $service->holdsScopes($grant, $this->scopeIdsOf($authRequest)) ? $grant : null;
    }

    private function clientOf(AuthorizationRequestInterface $authRequest): Client
    {
        /** @var ClientEntity $clientEntity */
        $clientEntity = $authRequest->getClient();
        return $clientEntity->getRecord();
    }

    /**
     * @return string[]
     */
    private function scopeIdsOf(AuthorizationRequestInterface $authRequest): array
    {
        return array_map(static fn($scope) => $scope->getIdentifier(), $authRequest->getScopes());
    }

    /**
     * Errors go back to the client only via a verified redirect URI, the others are shown here.
     *
     * @throws BadRequestHttpException
     */
    private function errorResponse(OAuthServerException $e): Response
    {
        if (!$e->hasRedirect()) {
            throw new BadRequestHttpException($e->getHint() ?? $e->getMessage(), 0, $e);
        }

        return ResponseBridge::toYii($e->generateHttpResponse(HttpFactory::instance()->createResponse()), Yii::$app->response);
    }

    /**
     * @return string[] the requested scopes reduced to what the client may get; `full` for the app
     */
    private function grantableScopes(AuthorizationRequestInterface $authRequest, Client $client): array
    {
        $allowed = (new GrantService())->getAllowedScopes($client);
        if ($client->type === Client::TYPE_SYSTEM) {
            return $allowed;
        }

        $requested = array_map(static fn($scope) => $scope->getIdentifier(), $authRequest->getScopes());
        return array_values(array_intersect($requested, $allowed));
    }

    private function redirectWithError(AuthorizationRequestInterface $authRequest, string $error): Response
    {
        $uri = $this->redirectUri($authRequest);
        $query = http_build_query(array_filter(
            ['error' => $error, 'state' => $authRequest->getState()],
            static fn($value) => $value !== null && $value !== '',
        ));

        return ResponseBridge::toYii(
            HttpFactory::instance()->createResponse(302)->withHeader('Location', $uri . (str_contains($uri, '?') ? '&' : '?') . $query),
            Yii::$app->response,
        );
    }

    /**
     * league allows omitting the redirect URI when the client has exactly one registered
     */
    private function redirectUri(AuthorizationRequestInterface $authRequest): string
    {
        if ($authRequest->getRedirectUri() !== null) {
            return (string)$authRequest->getRedirectUri();
        }

        $registered = $authRequest->getClient()->getRedirectUri();
        return (string)(is_array($registered) ? reset($registered) : $registered);
    }

    private function describeRedirect(string $uri): string
    {
        $parts = parse_url($uri);
        return $parts['host'] ?? (($parts['scheme'] ?? '') . ':');
    }
}
