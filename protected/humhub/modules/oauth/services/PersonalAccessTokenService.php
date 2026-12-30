<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\services;

use humhub\modules\oauth\models\Grant;
use humhub\modules\oauth\notifications\GrantCreatedNotification;
use humhub\modules\oauth\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\base\InvalidArgumentException;

/**
 * Personal access tokens: `hhpat_` + 32 random base62 characters + a 6-character base62
 * CRC32 of the random part. Only the SHA-256 of the whole token is stored.
 *
 * @since 1.20
 */
class PersonalAccessTokenService
{
    public const PREFIX = 'hhpat_';

    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    private const RANDOM_LENGTH = 32;
    private const CHECKSUM_LENGTH = 6;
    private const LIFETIMES = [7, 30, 90, 365];

    /**
     * Whether the user holds as many unexpired tokens as allowed.
     */
    public function hasReachedLimit(User $user): bool
    {
        $max = Module::instance()->getMaxPersonalAccessTokensPerUser();

        return $max > 0 && Grant::find()
            ->where(['user_id' => $user->id, 'type' => Grant::TYPE_PAT])
            ->andWhere(['or', ['expires_at' => null], ['>', 'expires_at', time()]])
            ->count() >= $max;
    }

    public static function getLimitMessage(): string
    {
        return Yii::t('OauthModule.base', 'You have reached the maximum of {n} personal access tokens. Revoke one to create a new token.', [
            'n' => Module::instance()->getMaxPersonalAccessTokensPerUser(),
        ]);
    }

    /**
     * @param string[] $scopeIds
     * @param int|null $lifetimeDays null = never expires (only when unlimited is allowed)
     * @return array{0: string, 1: Grant} the token (shown once) and its grant
     */
    public function create(User $user, string $name, array $scopeIds, ?int $lifetimeDays): array
    {
        if (!in_array($lifetimeDays, $this->getLifetimeOptions(), true)) {
            throw new InvalidArgumentException('Lifetime not allowed.');
        }

        [$token, $grant] = $this->store($user, $name, $scopeIds, $lifetimeDays, null);

        GrantCreatedNotification::send($user, payload: ['type' => 'pat', 'name' => $grant->name], dedupe: false);

        return [$token, $grant];
    }

    /**
     * @param string[] $scopeIds
     * @return array{0: string, 1: Grant}
     */
    private function store(User $user, string $name, array $scopeIds, ?int $lifetimeDays, ?string $issuer): array
    {
        $random = self::randomBase62(self::RANDOM_LENGTH);
        $token = self::PREFIX . $random . self::checksum($random);

        $grant = new Grant([
            'user_id' => $user->id,
            'type' => Grant::TYPE_PAT,
            'issuer' => $issuer,
            'name' => mb_substr($name, 0, 100),
            'token_hash' => hash('sha256', $token),
            'token_hint' => substr($token, -4),
            'expires_at' => $lifetimeDays === null ? null : time() + $lifetimeDays * 86400,
        ]);
        $grant->setScopeIds($scopeIds);
        $grant->save(false);

        return [$token, $grant];
    }

    /**
     * A token for a device connection of a module (`DeviceConnection`): its scopes are the
     * connection's, not bounded by the scopes for tokens, and it lives as long as allowed.
     * The caller checks the limit ([[hasReachedLimit()]]).
     *
     * @param string[] $scopeIds
     * @return array{0: string, 1: Grant} the token (shown once) and its grant
     */
    public function issue(User $user, string $issuer, string $name, array $scopeIds): array
    {
        [$token, $grant] = $this->store($user, $name, $scopeIds, $this->getLongestLifetime(), $issuer);

        GrantCreatedNotification::send($user, payload: ['type' => 'pat', 'name' => $grant->name], dedupe: false);

        return [$token, $grant];
    }

    /**
     * Keeps a secret a device already signs in with as a token of a device connection, e.g. a
     * password a module handed out before it used tokens. Only its hash is stored, and it has
     * no hint: it is not shaped like a token. Found by [[findImported()]], never by [[find()]].
     *
     * @param string[] $scopeIds
     * @param int|null $expiresAt null = never expires
     */
    public function import(User $user, string $issuer, string $name, array $scopeIds, string $secret, ?int $expiresAt): Grant
    {
        $grant = new Grant([
            'user_id' => $user->id,
            'type' => Grant::TYPE_PAT,
            'issuer' => $issuer,
            'name' => mb_substr($name, 0, 100),
            'token_hash' => hash('sha256', $secret),
            'expires_at' => $expiresAt,
        ]);
        $grant->setScopeIds($scopeIds);
        $grant->save(false);

        return $grant;
    }

    /**
     * The token a secret was imported as ([[import()]]) by the issuer.
     */
    public function findImported(string $secret, string $issuer): ?Grant
    {
        return Grant::findOne(['type' => Grant::TYPE_PAT, 'issuer' => $issuer, 'token_hash' => hash('sha256', $secret)]);
    }

    public function find(string $token): ?Grant
    {
        if (!self::isWellFormed($token)) {
            return null;
        }

        return Grant::findOne(['type' => Grant::TYPE_PAT, 'token_hash' => hash('sha256', $token)]);
    }

    /**
     * @return array<int|null> lifetimes in days the current settings allow; null = never
     */
    public function getLifetimeOptions(): array
    {
        $max = Module::instance()->getPatMaxLifetimeDays();
        if ($max === 0) {
            return [...self::LIFETIMES, null];
        }

        $options = array_values(array_filter(self::LIFETIMES, static fn(int $days): bool => $days <= $max));
        return $options !== [] ? $options : [$max];
    }

    /**
     * @return int|null the longest lifetime in days the settings allow; null = never expires
     */
    public function getLongestLifetime(): ?int
    {
        $options = $this->getLifetimeOptions();

        return in_array(null, $options, true) ? null : max($options);
    }

    public static function isWellFormed(string $token): bool
    {
        $length = strlen(self::PREFIX) + self::RANDOM_LENGTH + self::CHECKSUM_LENGTH;
        if (strlen($token) !== $length || !str_starts_with($token, self::PREFIX) || !preg_match('/^[A-Za-z0-9]+$/D', substr($token, strlen(self::PREFIX)))) {
            return false;
        }

        $random = substr($token, strlen(self::PREFIX), self::RANDOM_LENGTH);
        return hash_equals(self::checksum($random), substr($token, -self::CHECKSUM_LENGTH));
    }

    private static function checksum(string $random): string
    {
        return str_pad(self::toBase62(crc32($random)), self::CHECKSUM_LENGTH, '0', STR_PAD_LEFT);
    }

    private static function randomBase62(int $length): string
    {
        $result = '';
        while (strlen($result) < $length) {
            foreach (unpack('C*', random_bytes($length)) as $byte) {
                // rejection sampling keeps the distribution uniform
                if ($byte < 248 && strlen($result) < $length) {
                    $result .= self::ALPHABET[$byte % 62];
                }
            }
        }
        return $result;
    }

    private static function toBase62(int $number): string
    {
        $result = '';
        do {
            $result = self::ALPHABET[$number % 62] . $result;
            $number = intdiv($number, 62);
        } while ($number > 0);
        return $result;
    }
}
