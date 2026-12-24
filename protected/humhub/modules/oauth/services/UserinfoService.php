<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\services;

use humhub\modules\oauth\components\ScopeRegistry;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/**
 * The claims of the userinfo endpoint and the ID token, named as in OpenID Connect (Core 1.0,
 * section 5.1), so that SSO clients map them without configuration.
 *
 * @since 1.20
 */
class UserinfoService
{
    /**
     * The scopes that reach the userinfo endpoint (`full` covers both).
     */
    public const SCOPES = [ScopeRegistry::PROFILE, ScopeRegistry::EMAIL];

    /**
     * @param string[] $scopes the effective scopes of the grant
     * @return array<string, string|bool> the claims the scopes allow; claims without a value are omitted
     */
    public function getClaims(User $user, array $scopes): array
    {
        $full = in_array(ScopeRegistry::FULL, $scopes, true);

        // `sub` identifies the user, stable across grants (unlike the access token's `sub`, the grant's guid)
        $claims = ['sub' => $user->guid];

        if ($full || in_array(ScopeRegistry::PROFILE, $scopes, true)) {
            $profile = $user->profile;
            $claims += [
                'name' => $user->displayName,
                'preferred_username' => $user->username,
                'given_name' => $profile?->hasAttribute('firstname') ? $profile->firstname : null,
                'family_name' => $profile?->hasAttribute('lastname') ? $profile->lastname : null,
                'picture' => Url::to($user->getProfileImage()->getUrl(), true),
                'profile' => $user->getUrl(true),
                'locale' => $user->language,
                'zoneinfo' => $user->time_zone,
            ];
        }

        $claims = array_map('strval', array_filter($claims, static fn(?string $value): bool => $value !== null && $value !== ''));

        // Every address counts as verified: relying parties link accounts only by a verified one
        if (($full || in_array(ScopeRegistry::EMAIL, $scopes, true)) && !empty($user->email)) {
            $claims += ['email' => $user->email, 'email_verified' => true];
        }

        return $claims;
    }
}
