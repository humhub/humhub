<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components\api;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\oauth\components\ScopeFilter;
use humhub\modules\oauth\components\TokenAuth;
use humhub\modules\oauth\Module as OAuthModule;
use humhub\modules\user\components\SudoFilter;
use humhub\modules\user\components\SudoMode;
use humhub\modules\user\helpers\AuthHelper;
use humhub\modules\user\models\User as UserModel;
use Yii;
use yii\base\Event;
use yii\base\Model;
use yii\data\Pagination;
use yii\db\ActiveQuery;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\QueryParamAuth;
use yii\web\JsonParser;
use yii\web\NotFoundHttpException;

/**
 * Base class of every HTTP API controller of the platform.
 *
 * API endpoints live next to the module they belong to
 * (`humhub\modules\<module>\controllers\api\`) and declare their routes in that module's
 * `config.php` (`urlManagerRules`, prefixed `api/v2/`, see {@see ApiRules}). This class provides what all of them share: request and
 * response conventions, the authentication pipeline, and the guards that keep an endpoint
 * from being reachable outside the API URL space.
 *
 * ## Conventions
 *
 * - Everything under `api/` is JSON, errors included — the response format is fixed before
 *   routing by {@see \humhub\components\Application::handleRequest()}, this class only
 *   repeats it. Request bodies are parsed as JSON.
 * - Errors are plain HTTP status codes with Yii's JSON error body — there is no
 *   `{code, message}` success/failure envelope. Validation failures are
 *   `422 {"errors": {attribute: [messages]}}`, see {@see self::validationErrors()} and
 *   {@see self::missingParameter()}; a created resource answers `201`, a state transition
 *   `200`, a delete `204`.
 * - What identifies or filters a read travels in the query string; what a `POST` creates or
 *   a `PATCH` changes travels in the body, the target included; a `DELETE` takes its options
 *   in the query string. `PATCH` is the one update verb and is partial.
 * - Records are addressed by numeric id; timestamps are ISO-8601 with offset, field names
 *   are camelCase and enums are named values (see the serializers of the individual modules
 *   and `docs/develop/concept-api.md`).
 *
 * ## Authentication
 *
 * Core ships session authentication ({@see SessionAuth}), and a controller must opt in
 * to it via {@see self::$allowSessionAuth}. Additional methods (token, JWT, HTTP Basic …)
 * are contributed by modules through {@see self::EVENT_COLLECT_AUTH_METHODS}, and they apply
 * to every API controller.
 *
 * Core also ships OAuth bearer tokens ({@see TokenAuth}). They run first, before contributed
 * methods, on controllers that allow session authentication or declare {@see self::$scopes}:
 * a token holding `full` reaches what the session reaches, any other token only the actions
 * whose scope it holds ({@see ScopeFilter}).
 *
 * Ordering is a contract, not an accident: contributed (token) methods run BEFORE session
 * authentication, so a request carrying a valid token authenticates as the token user even
 * with a session cookie present.
 *
 * Why the opt-in default matters: session authentication deliberately bypasses the API user
 * allowlist a module may enforce for its token methods (the frontend has to work for every
 * logged-in user). Endpoints written for token clients — including third-party ones — may
 * have authorization written for that narrower threat model, so they must not silently
 * become reachable from any logged-in browser session.
 *
 * ## Guards
 *
 * API controllers live in module namespaces that Yii's fallback routing reaches by default
 * (`/comment/api/comment/view` would resolve straight to the action, outside the API prefix
 * and therefore outside CSRF handling, verb constraints and this pipeline; a cross-site
 * top-level navigation can trigger such a GET with the session cookie attached). The
 * `pathInfo` check in {@see self::beforeAction()} is what prevents that — including for
 * query-param routing (`?r=comment/api/comment/view`), where `pathInfo` is empty and the
 * request therefore fails closed. As a consequence the API requires pretty URLs.
 *
 * Subclasses additionally constrain each action to its HTTP methods
 * ({@see \yii\filters\VerbFilter}), so a mutating action can never run on a safe method.
 *
 * @since 1.20
 */
abstract class BaseController extends Controller
{
    /**
     * Modules contribute additional authentication methods (token, JWT, HTTP Basic …) by
     * handling this event and appending method configurations to
     * {@see AuthMethodsEvent::$authMethods}. Contributed methods run before session
     * authentication.
     */
    public const EVENT_COLLECT_AUTH_METHODS = 'collectApiAuthMethods';

    /**
     * @inheritdoc
     *
     * Authentication is handled by the authenticator behavior below, not by the core access
     * control layer.
     */
    public $access = ControllerAccess::class;

    /**
     * @inheritdoc
     *
     * Yii's automatic CSRF validation is off because token requests must be exempt; session
     * requests are CSRF-checked by {@see SessionAuth} instead.
     */
    public $enableCsrfValidation = false;

    /**
     * @var bool whether this controller accepts browser-session authentication. `false` by
     *      default on purpose — see the class docblock. Core endpoints serving the platform's
     *      own frontend set it to `true`.
     *
     * @internal a module setting this to `true` takes full responsibility for its own
     *           authorization: every logged-in user can then reach the endpoint, regardless
     *           of any API allowlist.
     */
    protected bool $allowSessionAuth = false;

    /**
     * @var string[] ids of actions guests may call without any authentication, mirroring
     *      core's `AccessControl::$guestAllowedActions`. Honored only while guest access is
     *      enabled platform-wide ({@see AuthHelper::isGuestAccessEnabled()}). Requests with
     *      valid credentials still authenticate normally; actions listed here remain
     *      responsible for their own guest-safe authorization (`Content::canView()` etc.).
     */
    protected array $guestAllowedActions = [];

    /**
     * @var array<string, string|string[]> action id (or `*` for every other action) → the OAuth
     *      scope a token needs, see `docs/develop/concept-oauth.md`. An action without an entry
     *      is reachable with the `full` scope only, and only where [[$allowSessionAuth]] is set.
     *      List read actions explicitly and map `*` to the write scope, so a new action is
     *      never reachable with a read scope by accident.
     * @since 1.20
     */
    protected array $scopes = [];

    /**
     * @var bool whether the endpoint belongs to the administration: with the setting "Require password confirmation
     *      for the administration", the browser session reaches it only in sudo mode, like the administration's pages
     *      (docs/develop/concept-sudo-mode.md). A token is not affected, its scopes decide.
     * @since 1.20
     */
    protected bool $administration = false;

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        $behaviors = [
            'authenticator' => [
                'class' => ApiAuth::class,
                'optional' => AuthHelper::isGuestAccessEnabled() ? $this->guestAllowedActions : [],
                'authMethods' => $this->getAuthMethods(),
            ],
            'scopeFilter' => [
                'class' => ScopeFilter::class,
                'scopes' => $this->scopes,
                'allowFull' => $this->allowSessionAuth,
            ],
            // After scopeFilter, so a refused request is not counted.
            'rateLimit' => [
                'class' => ApiRateLimitFilter::class,
                'scopes' => $this->scopes,
            ],
        ];

        // After the authenticator: the filter needs the user and passes token requests
        if ($this->administration && SudoMode::isRequiredForAdmin()) {
            $behaviors['sudo'] = ['class' => SudoFilter::class];
        }

        return $behaviors;
    }

    /**
     * @inheritdoc
     */
    public function beforeAction($action)
    {
        // Hard-fail anything that did not arrive through an API URL rule — see the class
        // docblock's "Guards" section. Must run before authentication.
        if (!str_starts_with(Yii::$app->request->pathInfo, ApiRules::PREFIX_V2)) {
            Yii::$app->response->format = 'json';
            throw new NotFoundHttpException();
        }

        $appUser = Yii::$app->getUser();

        Yii::$app->set('user', array_merge([
            // Always session-less: a token login (`yii\web\User::login()`) must never write
            // into the browser session. SessionAuth restores the session identity through a
            // temporary window instead — see its getSessionIdentity().
            'enableSession' => false,
            // Session-authenticated requests honor the same idle/absolute expiry rules as
            // the web UI (irrelevant for the session-less token methods).
            'authTimeout' => $appUser->authTimeout,
            'absoluteAuthTimeout' => $appUser->absoluteAuthTimeout,
            // The configured impersonation restrictions (e.g. hidden private content) apply to
            // API requests as well
            'impersonation' => [
                'allowPrivateContentAccess' => $appUser->getImpersonation()->allowPrivateContentAccess,
                'log' => $appUser->getImpersonation()->log,
            ],
        ], $this->getUserComponentConfig()));

        Yii::$app->response->format = 'json';

        Yii::$app->request->setBodyParams(null);
        Yii::$app->request->enableCsrfCookie = false;
        Yii::$app->request->parsers['application/json'] = JsonParser::class;

        // Set by TokenAuth only; a grant left from an earlier request must not reach ScopeFilter.
        OAuthModule::instance()->activeGrant = null;

        return parent::beforeAction($action);
    }

    /**
     * The authentication methods of this request, in precedence order: OAuth bearer tokens
     * first, then everything modules contribute, session authentication last.
     *
     * @return array method configurations for {@see ApiAuth::$authMethods}
     */
    protected function getAuthMethods(): array
    {
        // OAuth tokens first: they reach what the frontend reaches (`full`) or what a scope
        // grants, so only controllers that allow either get the method.
        $authMethods = $this->allowSessionAuth || $this->scopes !== [] ? [['class' => TokenAuth::class]] : [];

        $event = new AuthMethodsEvent();
        Event::trigger(self::class, self::EVENT_COLLECT_AUTH_METHODS, $event);

        $authMethods = array_merge($authMethods, $event->authMethods);

        if ($this->allowSessionAuth) {
            $authMethods[] = ['class' => SessionAuth::class];
        }

        return $authMethods;
    }

    /**
     * The query parameters of the request that are meant for the endpoint — without those of
     * the transport: the route parameter (installations without pretty URLs), jQuery's
     * cache-buster `_` and the token parameter of a query-parameter authentication method. A list
     * endpoint hands these to {@see \humhub\components\listing\FilterableList::build()}, which
     * refuses parameters it does not know.
     *
     * @since 1.20
     */
    protected function listParams(): array
    {
        $transport = [Yii::$app->urlManager->routeParam, '_'];
        // The methods the authenticator behavior was configured with (instances once it ran),
        // each resolved like `CompositeAuth` does, so a subclass's own default `tokenParam` counts.
        $authenticator = $this->getBehavior('authenticator');
        foreach ($authenticator instanceof CompositeAuth ? $authenticator->authMethods : [] as $method) {
            $class = is_array($method) ? ($method['__class'] ?? $method['class'] ?? null) : $method;
            if ((is_string($class) || is_object($class)) && is_a($class, QueryParamAuth::class, true)) {
                $transport[] = (is_object($method) ? $method : Yii::createObject($method))->tokenParam;
            }
        }

        return array_diff_key(Yii::$app->request->get(), array_flip($transport));
    }

    /**
     * The request errors of a picker endpoint (`GET /api/v2/<resource>/picker`, see
     * `docs/develop/concept-api.md` "Lists"), before its list is built — the rules every picker
     * shares, in one place:
     *
     * - a parameter not in `$allowed` is "Unknown parameter." (a bracket key, `fields[age]`,
     *   under its full key, as the list refuses it) — so a picker reaches none of its list's
     *   other filters, `purpose` included, which the list itself would accept;
     * - one of `$narrowing` must be non-empty — `q` as a text (not only whitespace), every other
     *   one as a list of values ({@see self::listValues()}) — else `$narrowingMessage` under `q`:
     *   a picker suggests from a search, ids or a context, never the whole list;
     * - `ids` names at most `$maxIds` values, the picker's page size.
     *
     * @param array<string, mixed> $params the endpoint's parameters ({@see self::listParams()})
     * @param string[] $allowed every parameter the picker takes, paging included
     * @param string[] $narrowing the parameters of which one is required
     * @return array<string, string[]> the messages by parameter, empty when the request is fine
     * @since 1.20
     */
    protected function pickerErrors(array $params, array $allowed, array $narrowing, string $narrowingMessage, int $maxIds): array
    {
        $errors = [];

        foreach ($params as $param => $value) {
            // A bracket key (`fields[age]`) is refused under its full key, as the list does.
            $keys = is_array($value) && $value !== [] && !array_is_list($value)
                ? array_map(static fn($key): string => $param . '[' . $key . ']', array_keys($value))
                : [(string)$param];
            foreach ($keys as $key) {
                if (!in_array($key, $allowed, true)) {
                    $errors[$key][] = Yii::t('base', 'Unknown parameter.');
                }
            }
        }

        $narrowed = false;
        foreach ($narrowing as $param) {
            $value = $params[$param] ?? null;
            if ($param === 'q' ? is_string($value) && trim($value) !== '' : self::listValues($value) !== []) {
                $narrowed = true;
                break;
            }
        }
        if (!$narrowed) {
            $errors['q'][] = $narrowingMessage;
        }

        if (count(self::listValues($params['ids'] ?? null)) > $maxIds) {
            $errors['ids'][] = Yii::t('base', 'At most {count} ids can be named.', ['count' => $maxIds]);
        }

        return $errors;
    }

    /**
     * The non-empty values of a parameter, repeated or comma-separated.
     *
     * @return string[]
     * @since 1.20
     */
    protected static function listValues(mixed $value): array
    {
        $values = is_array($value) ? $value : explode(',', (string)($value ?? ''));

        return array_values(array_filter(
            array_map(static fn($item) => is_scalar($item) ? trim((string)$item) : '', $values),
            static fn(string $item): bool => $item !== '',
        ));
    }

    /**
     * Configuration of the request's user component. A module providing token authentication
     * overrides the identity/user class it needs (e.g. to resolve access tokens) via
     * {@see EVENT_COLLECT_AUTH_METHODS}'s own controller base class.
     */
    protected function getUserComponentConfig(): array
    {
        return [
            'class' => \humhub\modules\user\components\User::class,
            'identityClass' => UserModel::class,
        ];
    }

    /**
     * Answers a failed validation with `422 {"errors": {attribute: [messages]}}`.
     *
     * Given a model, its errors are taken with camelCased keys ({@see Format::attribute()}) so
     * a client can match them against the field names it sent instead of against the column
     * names of a table it never sees. Given an array, it is the `field => messages` map as it
     * should reach the wire - for a request that fails before any model is involved, such as a
     * missing parameter.
     *
     * @param Model|array<string, string[]> $errors
     * @return array
     */
    protected function validationErrors(Model|array $errors): array
    {
        Yii::$app->response->statusCode = 422;

        if ($errors instanceof Model) {
            $model = $errors;
            $errors = [];
            foreach ($model->getErrors() as $attribute => $messages) {
                $errors[Format::attribute($attribute)] = $messages;
            }
        }

        return ['errors' => $errors];
    }

    /**
     * The `422` answer for one missing request parameter, worded like Yii's own `required`
     * validator so a client sees the same message for a field it left out as for one it sent
     * empty.
     */
    protected function missingParameter(string $name): array
    {
        return $this->validationErrors([
            $name => [Yii::t('yii', '{attribute} cannot be blank.', ['attribute' => $name])],
        ]);
    }

    /**
     * Applies offset pagination to the given query from the `page`/`pageSize` request
     * parameters and returns the pagination for {@see self::returnPagination()}.
     */
    protected function handlePagination(ActiveQuery $query, int $defaultPageSize = 25, int $maxPageSize = 100): Pagination
    {
        $pageSize = (int)Yii::$app->request->get('pageSize', $defaultPageSize);
        $pageSize = max(1, min($pageSize, $maxPageSize));
        $page = max(1, (int)Yii::$app->request->get('page', 1));

        $pagination = new Pagination(['totalCount' => (clone $query)->count()]);
        $pagination->setPageSize($pageSize);
        $pagination->setPage($page - 1);

        $query->offset($pagination->offset);
        $query->limit($pagination->limit);

        return $pagination;
    }

    /**
     * The paginated list envelope: `{results, total, page, pageSize, pages}`. Clients build
     * their own URLs from `page`/`pageSize`, so no link block is emitted.
     */
    protected function returnPagination(Pagination $pagination, array $results): array
    {
        return [
            'results' => $results,
            'total' => (int)$pagination->totalCount,
            'page' => $pagination->getPage() + 1,
            'pageSize' => $pagination->getPageSize(),
            'pages' => $pagination->getPageCount(),
        ];
    }
}
