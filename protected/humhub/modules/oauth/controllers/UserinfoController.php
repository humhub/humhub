<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\controllers;

use humhub\modules\oauth\components\ScopeRegistry;
use humhub\modules\oauth\components\TokenAuth;
use humhub\modules\oauth\Module;
use humhub\modules\oauth\services\GrantService;
use humhub\modules\oauth\services\UserinfoService;
use humhub\modules\user\models\User;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\Response;
use yii\web\User as WebUser;

/**
 * The userinfo endpoint: the claims of the token's user for SSO clients, see
 * `docs/develop/concept-oauth.md` "Userinfo".
 *
 * Authenticated by a bearer token only; a session or cookie the request carries is ignored,
 * errors answer as RFC 6750 describes.
 *
 * @since 1.20
 */
class UserinfoController extends Controller
{
    /**
     * @inheritdoc
     */
    public $enableCsrfValidation = false;

    /**
     * @inheritdoc
     */
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['index' => ['GET', 'POST']],
            ],
        ];
    }

    public function actionIndex(): Response
    {
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_JSON;
        $response->getHeaders()->set('Cache-Control', 'no-store');

        $module = Module::instance();
        $module->activeGrant = null;

        // A user component of its own, without session: the token user is never logged in
        $user = Yii::createObject(['class' => WebUser::class, 'identityClass' => User::class, 'enableSession' => false, 'enableAutoLogin' => false]);
        try {
            $identity = (new TokenAuth())->authenticate($user, Yii::$app->request, $response);
        } catch (HttpException) {
            return $this->unauthorized($response, 'invalid_token', 'The access token is invalid or expired.');
        }

        $grant = $module->activeGrant;
        if ($identity === null || $grant === null) {
            $hasToken = Yii::$app->request->getHeaders()->has('Authorization');
            return $this->unauthorized($response, $hasToken ? 'invalid_token' : null, $hasToken ? 'The access token is invalid or expired.' : 'The access token is missing.');
        }

        $scopes = (new GrantService())->getEffectiveScopes($grant);
        if (!in_array(ScopeRegistry::FULL, $scopes, true) && array_intersect([ScopeRegistry::OPENID, ...UserinfoService::SCOPES], $scopes) === []) {
            $scope = implode(' ', UserinfoService::SCOPES);
            $response->setStatusCode(403);
            $response->getHeaders()->set('WWW-Authenticate', 'Bearer error="insufficient_scope", scope="' . $scope . '"');
            $response->data = ['error' => 'insufficient_scope', 'scope' => $scope];
            return $response;
        }

        $response->data = (new UserinfoService())->getClaims($grant->user, $scopes);
        return $response;
    }

    /**
     * A request without a token gets no error code in the challenge (RFC 6750, section 3.1).
     */
    private function unauthorized(Response $response, ?string $error, string $description): Response
    {
        $response->setStatusCode(401);
        $response->getHeaders()->set('WWW-Authenticate', $error === null ? 'Bearer' : 'Bearer error="' . $error . '"');
        $response->data = ['error' => $error ?? 'invalid_token', 'error_description' => $description];
        return $response;
    }
}
