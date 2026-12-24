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
use humhub\modules\oauth\components\SignInContext;
use humhub\modules\oauth\entities\ClientEntity;
use humhub\modules\oauth\entities\ScopeEntity;
use humhub\modules\oauth\entities\UserEntity;
use humhub\modules\oauth\models\Client;
use humhub\modules\oauth\models\Grant;
use humhub\modules\oauth\Module;
use humhub\modules\oauth\notifications\GrantCreatedNotification;
use humhub\modules\oauth\repositories\ClientRepository;
use humhub\modules\oauth\services\GrantService;
use humhub\modules\oauth\services\IdTokenService;
use humhub\modules\user\components\SudoFilter;
use humhub\modules\user\components\SudoMode;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use Yii;
use yii\web\BadRequestHttpException;
use yii\helpers\Url;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * The authorization endpoint: a regular web route, so login (any method), gates and consent
 * run in the browser before a code is issued. Takes the OpenID Connect parameters `nonce`,
 * `prompt` and `max_age`, see `docs/develop/concept-oauth.md` "OpenID Connect".
 *
 * @since 1.20
 */
class AuthorizeController extends Controller
{
    private const SESSION_KEY = 'oauth.authRequests';

    /**
     * When the user first reached an authorization request, by request: `prompt=login` and `max_age` count from it.
     */
    private const SESSION_KEY_ARRIVALS = 'oauth.authArrivals';

    /**
     * Pending consent requests kept per session, the oldest are dropped.
     */
    private const MAX_PENDING_REQUESTS = 5;

    private const MAX_NONCE_LENGTH = 255;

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
            'sudo' => [
                'class' => SudoFilter::class,
                'when' => $this->needsSudoMode(...),
                'confirmedSince' => $this->requiredConfirmation(...),
            ],
        ]);
    }

    /**
     * With `prompt=none` the user sees no page: what would ask them answers the client with an error instead (OpenID
     * Connect Core 1.0, section 3.1.2.6). Before the access control, which would send a guest to the login.
     */
    public function beforeAction($action)
    {
        // OpenID Connect allows the authorization request as POST (Core 1.0, section 3.1.2.1). It may come cross-site,
        // without a CSRF token and without the session cookie (SameSite=Lax): it continues as GET, which carries it
        $request = Yii::$app->request;
        if ($request->isPost && $request->post('client_id') !== null && $request->post('decision') === null) {
            $this->enableCsrfValidation = false;
            Yii::$app->response->redirect(Url::to(['/oauth/authorize/index'] + array_filter($request->post(), 'is_string')), 303, false);
            return false;
        }

        // A guest's arrival is recorded before the login: signing in on the way is the authentication asked for
        $this->requiredConfirmation();

        if (Yii::$app->request->isGet && in_array('none', $this->prompts(), true)) {
            $authRequest = $this->validatedRequest();
            if ($authRequest instanceof Response) {
                return false;
            }

            if (Yii::$app->user->isGuest || $this->isHintForAnotherUser($authRequest)
                || ($this->needsSudoMode() && !SudoMode::forCurrentUser()->isActive($this->requiredConfirmation()))) {
                $this->redirectWithError($authRequest, 'login_required');
                return false;
            }
        }

        return parent::beforeAction($action);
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

        // A guest's hint is compared after the login
        if ($this->isHintForAnotherUser($authRequest)) {
            return $this->redirectWithError($authRequest, 'login_required');
        }

        // The consent is asked once: a sign-in within a grant that holds the scopes continues it. Not for a public
        // client, anybody could pose as it (RFC 8252, section 8.6), the user confirms every sign-in.
        $skipConsent = $client->type === Client::TYPE_ADMIN && $client->skip_consent;
        if (!in_array('consent', $this->prompts(), true)
            && ($skipConsent || ($client->isConfidential() && $this->findCoveringGrant($authRequest) instanceof Grant))) {
            return $this->complete($authRequest, true, $this->nonce());
        }

        if (in_array('none', $this->prompts(), true)) {
            return $this->redirectWithError($authRequest, 'consent_required');
        }

        $requestId = Yii::$app->security->generateRandomString(32);
        $pending = $this->pendingRequests();
        $pending[$requestId] = ['userId' => (int)Yii::$app->user->id, 'request' => $authRequest, 'nonce' => $this->nonce()];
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

        $nonce = $stored['nonce'] ?? null;
        return $this->complete($authRequest, Yii::$app->request->post('decision') === 'allow', is_string($nonce) ? $nonce : null);
    }

    private function complete(AuthorizationRequestInterface $authRequest, bool $approved, ?string $nonce): Response
    {
        $userEntity = new UserEntity('');

        if ($approved) {
            /** @var ClientEntity $clientEntity */
            $clientEntity = $authRequest->getClient();
            $user = Yii::$app->user->getIdentity();
            $service = new GrantService();

            // The client may have been disabled or changed since the request was validated
            $client = (new ClientRepository())->findUsableClient($clientEntity->getIdentifier());
            if (!$client instanceof Client || !$service->isClientAvailableTo($client, $user)) {
                return $this->redirectWithError($authRequest, 'access_denied');
            }

            // A user holds one grant per admin client: a later sign-in continues it, with any new scopes added
            $grant = $service->findReusableGrant($user, $client);
            if ($grant instanceof Grant) {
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

        // The code keeps what the ID token repeats: the nonce and when the user last authenticated
        $server = AuthorizationServerFactory::createAuthorizationServer(
            new SignInContext($nonce, SudoMode::forCurrentUser()?->getConfirmedAt()),
        );

        $response = HttpFactory::instance()->createResponse();
        try {
            $response = $server->completeAuthorizationRequest($authRequest, $response);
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

        // Request objects are not supported (OpenID Connect Core 1.0, section 3.1.2.6)
        foreach (['request' => 'request_not_supported', 'request_uri' => 'request_uri_not_supported'] as $param => $error) {
            if (Yii::$app->request->get($param) !== null) {
                return $this->validated = $this->redirectWithError($authRequest, $error);
            }
        }

        // OpenID Connect: `prompt=none` stands alone, `max_age` is a number of seconds
        $maxAge = Yii::$app->request->get('max_age');
        $nonce = Yii::$app->request->get('nonce');
        if ((in_array('none', $this->prompts(), true) && count($this->prompts()) > 1)
            || ($maxAge !== null && (!is_string($maxAge) || !ctype_digit($maxAge)))
            || ($nonce !== null && (!is_string($nonce) || strlen($nonce) > self::MAX_NONCE_LENGTH))) {
            return $this->validated = $this->redirectWithError($authRequest, 'invalid_request');
        }

        $scopeIds = $this->grantableScopes($authRequest, $this->clientOf($authRequest));
        if ($scopeIds === []) {
            return $this->validated = $this->redirectWithError($authRequest, 'invalid_scope');
        }
        $authRequest->setScopes(array_map(static fn(string $id): ScopeEntity => new ScopeEntity($id), $scopeIds));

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

        // `prompt=login` and `max_age` ask for a recent confirmation in any case
        if ($this->requiredConfirmation() !== null) {
            return true;
        }

        return !$this->clientOf($authRequest)->isConfidential() || !$this->findCoveringGrant($authRequest) instanceof Grant;
    }

    /**
     * @return string[] the values of `prompt`: `none`, `login`, `consent`; `select_account` is ignored, a user has one
     * account
     */
    private function prompts(): array
    {
        $prompt = Yii::$app->request->get('prompt');
        return is_string($prompt) ? array_values(array_filter(explode(' ', $prompt), 'strlen')) : [];
    }

    /**
     * Whether the `id_token_hint` names another user than the signed-in one. A hint that does not verify (signature,
     * issuer, the client as audience) is ignored.
     */
    private function isHintForAnotherUser(AuthorizationRequestInterface $authRequest): bool
    {
        $hint = Yii::$app->request->get('id_token_hint');
        $claims = is_string($hint) && $hint !== '' ? (new IdTokenService())->parseHint($hint) : null;

        return $claims !== null
            && in_array($authRequest->getClient()->getIdentifier(), $claims['aud'], true)
            && $claims['sub'] !== Yii::$app->user->getIdentity()?->guid;
    }

    private function nonce(): ?string
    {
        $nonce = Yii::$app->request->get('nonce');
        return is_string($nonce) && $nonce !== '' ? $nonce : null;
    }

    /**
     * @return int|null the time the last confirmation must not be older than, for `prompt=login` and `max_age`,
     * counted from the user's arrival at this request; null without them
     */
    private function requiredConfirmation(): ?int
    {
        if (!Yii::$app->request->isGet) {
            return null;
        }

        $login = in_array('login', $this->prompts(), true);
        $maxAge = Yii::$app->request->get('max_age');
        if (!$login && (!is_string($maxAge) || !ctype_digit($maxAge))) {
            return null;
        }

        $arrivedAt = $this->arrivedAt();
        return $login ? $arrivedAt : $arrivedAt - (int)$maxAge;
    }

    /**
     * When the user first reached this request. It outlives the login or confirmation it leads to, which return to the
     * same URL: in the session, which a guest's arrival keeps through the login, and for a signed-in user also in the
     * cache, since signing in again with an SSO client ends the session (`user/sudo/relogin`). Arrivals older than an
     * authorization code lifetime are forgotten.
     */
    private function arrivedAt(): int
    {
        $lifetime = Module::instance()->authCodeLifetime;
        $key = hash('sha256', (string)Yii::$app->request->getQueryString());

        $session = Yii::$app->session;
        $arrivals = $session->get(self::SESSION_KEY_ARRIVALS);
        $arrivals = array_filter(is_array($arrivals) ? $arrivals : [], static fn($time): bool => is_int($time) && $time >= time() - $lifetime);

        $cacheKey = Yii::$app->user->isGuest ? null : 'oauth.authArrival.' . Yii::$app->user->id . '.' . $key;
        $cached = $cacheKey === null ? false : Yii::$app->cache->get($cacheKey);

        $arrivedAt = min(array_filter([$arrivals[$key] ?? null, is_int($cached) ? $cached : null, time()]));

        if (!isset($arrivals[$key])) {
            $arrivals[$key] = $arrivedAt;
            $session->set(self::SESSION_KEY_ARRIVALS, array_slice($arrivals, -self::MAX_PENDING_REQUESTS, null, true));
        }
        if ($cacheKey !== null && !is_int($cached)) {
            Yii::$app->cache->set($cacheKey, $arrivedAt, $lifetime);
        }

        return $arrivedAt;
    }

    /**
     * The user's grant for the client of the request, if it holds every scope of the request.
     */
    private function findCoveringGrant(AuthorizationRequestInterface $authRequest): ?Grant
    {
        $service = new GrantService();
        $grant = $service->findReusableGrant(Yii::$app->user->getIdentity(), $this->clientOf($authRequest));

        return $grant instanceof Grant && $service->holdsScopes($grant, $this->scopeIdsOf($authRequest)) ? $grant : null;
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
        return array_map(static fn(\League\OAuth2\Server\Entities\ScopeEntityInterface $scope): string => $scope->getIdentifier(), $authRequest->getScopes());
    }

    /**
     * Errors go back to the client only via a verified redirect URI, the others are shown here.
     *
     * @throws BadRequestHttpException
     */
    private function errorResponse(OAuthServerException $e): Response
    {
        if (!$e->hasRedirect()) {
            // league answers an unregistered redirect URI as `invalid_client` ("Client authentication failed")
            throw new BadRequestHttpException($e->getErrorType() === 'invalid_client'
                ? Yii::t('OauthModule.base', 'The app is unknown, or the address it wants to return to is not registered for it.')
                : $e->getHint() ?? $e->getMessage(), 0, $e);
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

        $requested = array_map(static fn(\League\OAuth2\Server\Entities\ScopeEntityInterface $scope): string => $scope->getIdentifier(), $authRequest->getScopes());
        return array_values(array_intersect($requested, $allowed));
    }

    private function redirectWithError(AuthorizationRequestInterface $authRequest, string $error): Response
    {
        $uri = $this->redirectUri($authRequest);
        $query = http_build_query(array_filter(
            ['error' => $error, 'state' => $authRequest->getState()],
            static fn(?string $value): bool => $value !== null && $value !== '',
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
            return $authRequest->getRedirectUri();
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
