<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\repositories;

use humhub\modules\oauth\components\ScopeRegistry;
use humhub\modules\oauth\components\SignInContext;
use humhub\modules\oauth\entities\AuthCodeEntity;
use humhub\modules\oauth\models\AuthCode;
use humhub\modules\oauth\models\Grant;
use humhub\modules\oauth\services\GrantService;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Exception\UniqueTokenIdentifierConstraintViolationException;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;
use yii\db\IntegrityException;

/**
 * @since 1.20
 */
class AuthCodeRepository implements AuthCodeRepositoryInterface
{
    /**
     * @param SignInContext $signIn what an issued code keeps; filled from the redeemed code
     */
    public function __construct(private readonly SignInContext $signIn = new SignInContext())
    {
    }

    public function getNewAuthCode(): AuthCodeEntityInterface
    {
        return new AuthCodeEntity();
    }

    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        $grant = Grant::findByGuid($authCodeEntity->getUserIdentifier());
        if (!$grant instanceof Grant) {
            throw OAuthServerException::invalidGrant('The authorization is no longer valid.');
        }

        try {
            (new AuthCode([
                'id' => $authCodeEntity->getIdentifier(),
                'grant_id' => $grant->id,
                'openid' => (int)in_array(ScopeRegistry::OPENID, array_map(static fn(\League\OAuth2\Server\Entities\ScopeEntityInterface $scope): string => $scope->getIdentifier(), $authCodeEntity->getScopes()), true),
                'nonce' => $this->signIn->nonce,
                'auth_time' => $this->signIn->authTime,
                'expires_at' => $authCodeEntity->getExpiryDateTime()->getTimestamp(),
                'is_revoked' => 0,
            ]))->save(false);
        } catch (IntegrityException) {
            throw UniqueTokenIdentifierConstraintViolationException::create();
        }
    }

    public function revokeAuthCode(string $codeId): void
    {
        AuthCode::updateAll(['is_revoked' => 1], ['id' => $codeId]);
    }

    /**
     * A code used twice revokes everything issued from it (RFC 6749 §4.1.2).
     */
    public function isAuthCodeRevoked(string $codeId): bool
    {
        $code = AuthCode::findOne(['id' => $codeId]);
        if ($code === null) {
            return true;
        }

        $service = new GrantService();

        if ($code->is_revoked) {
            $service->revoke($code->grant);
            return true;
        }

        if ($code->expires_at < time() || !$service->isUsable($code->grant)) {
            return true;
        }

        // Claimed atomically, so concurrent exchanges of one code cannot both succeed
        if (AuthCode::updateAll(['is_revoked' => 1], ['id' => $codeId, 'is_revoked' => 0]) === 0) {
            $service->revoke($code->grant);
            return true;
        }

        $this->signIn->openid = (bool)$code->openid;
        $this->signIn->nonce = $code->nonce;
        $this->signIn->authTime = $code->auth_time === null ? null : (int)$code->auth_time;

        return false;
    }
}
