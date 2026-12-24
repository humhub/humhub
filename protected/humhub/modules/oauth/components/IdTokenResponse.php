<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\components;

use humhub\modules\oauth\models\Grant;
use humhub\modules\oauth\services\IdTokenService;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\ResponseTypes\BearerTokenResponse;
use SensitiveParameter;

/**
 * The token response with the ID token of OpenID Connect, when the sign-in was requested with the scope `openid`:
 * at the code exchange and at every refresh of it (OpenID Connect Core 1.0, section 12.2). See
 * `docs/develop/concept-oauth.md` "OpenID Connect".
 *
 * @since 1.20
 */
final class IdTokenResponse extends BearerTokenResponse
{
    public function __construct(private readonly SignInContext $signIn)
    {
    }

    /**
     * @inheritdoc
     */
    protected function getExtraParams(#[SensitiveParameter] AccessTokenEntityInterface $accessToken): array
    {
        $user = Grant::findByGuid($accessToken->getUserIdentifier())?->user;
        if (!$this->signIn->openid || $user === null) {
            return [];
        }

        return ['id_token' => (new IdTokenService())->create(
            $user,
            $accessToken->getClient()->getIdentifier(),
            array_map(static fn(\League\OAuth2\Server\Entities\ScopeEntityInterface $scope): string => $scope->getIdentifier(), $accessToken->getScopes()),
            $accessToken->getExpiryDateTime(),
            $this->signIn->authTime,
            $this->signIn->nonce,
        )];
    }
}
