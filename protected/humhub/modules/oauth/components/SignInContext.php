<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\components;

/**
 * The sign-in the codes and tokens of one request belong to, for the ID token of OpenID Connect. At the authorization
 * endpoint it is what the issued code keeps; at the token endpoint the repositories fill it from the redeemed code or
 * refresh token, the new refresh token keeps it and the token response reads it.
 *
 * @since 1.20
 */
final class SignInContext
{
    /**
     * @param string|null $nonce the `nonce` of the authorization request; repeated in the first ID token only
     * @param int|null $authTime when the user authenticated, see `SudoMode::getConfirmedAt()`
     * @param bool $openid whether the authorization request had the scope `openid`
     */
    public function __construct(
        public ?string $nonce = null,
        public ?int $authTime = null,
        public bool $openid = false,
    ) {
    }
}
