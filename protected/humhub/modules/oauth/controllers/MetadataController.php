<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\controllers;

use humhub\modules\oauth\components\ScopeRegistry;
use humhub\modules\oauth\Module;
use Yii;
use yii\web\Controller;
use yii\web\Response;

/**
 * Authorization server metadata (RFC 8414), also served as OpenID Connect discovery, and the JWKS.
 *
 * @since 1.20
 */
class MetadataController extends Controller
{
    /**
     * The claims of the ID token and the userinfo endpoint.
     */
    private const CLAIMS = [
        'iss', 'sub', 'aud', 'exp', 'iat', 'auth_time', 'nonce', 'name', 'preferred_username', 'given_name',
        'family_name', 'picture', 'profile', 'locale', 'zoneinfo', 'email', 'email_verified',
    ];

    public function actionIndex(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $module = Module::instance();

        return [
            'issuer' => $module->getIssuer(),
            'authorization_endpoint' => $module->getEndpointUrl(['/oauth/authorize/index']),
            'token_endpoint' => $module->getEndpointUrl(['/oauth/token/token']),
            'revocation_endpoint' => $module->getEndpointUrl(['/oauth/token/revoke']),
            'userinfo_endpoint' => $module->getEndpointUrl(['/oauth/userinfo/index']),
            'jwks_uri' => $module->getEndpointUrl(['/oauth/metadata/jwks']),
            'end_session_endpoint' => $module->getEndpointUrl(['/oauth/logout/index']),
            'response_types_supported' => ['code'],
            'response_modes_supported' => ['query'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none', 'client_secret_basic', 'client_secret_post'],
            'revocation_endpoint_auth_methods_supported' => ['none', 'client_secret_basic', 'client_secret_post'],
            'scopes_supported' => array_keys(ScopeRegistry::getScopes()),
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => ['RS256'],
            'claims_supported' => self::CLAIMS,
            'request_uri_parameter_supported' => false,
        ];
    }

    /**
     * The keys that verify the ID tokens (RFC 7517).
     */
    public function actionJwks(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return ['keys' => Module::instance()->getKeyStore()->getJsonWebKeys()];
    }
}
