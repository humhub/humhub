<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\components;

use Defuse\Crypto\Key;
use humhub\modules\oauth\Module;
use yii\base\InvalidConfigException;

/**
 * The signing key pair and the encryption key of the authorization server.
 *
 * Stored in the module settings so every node of a cluster shares them; module properties
 * (value or `file://` path) take precedence for deployments that manage secrets elsewhere.
 *
 * @since 1.20
 */
final class KeyStore
{
    public const SETTING_PRIVATE_KEY = 'privateKey';
    public const SETTING_PUBLIC_KEY = 'publicKey';
    public const SETTING_ENCRYPTION_KEY = 'encryptionKey';
    public const SETTING_NEXT_PRIVATE_KEY = 'nextPrivateKey';
    public const SETTING_NEXT_PUBLIC_KEY = 'nextPublicKey';
    public const SETTING_PREVIOUS_PUBLIC_KEY = 'previousPublicKey';
    public const SETTING_ROTATED_AT = 'keyRotatedAt';

    /**
     * Prefix of the `kid` header — how `TokenAuth` recognizes its own tokens.
     */
    public const KEY_ID_PREFIX = 'hh-';

    public function __construct(private readonly Module $module)
    {
    }

    public function getPrivateKey(): string
    {
        $this->assertNoPartialOverride();
        return $this->resolve($this->module->privateKey, self::SETTING_PRIVATE_KEY);
    }

    public function getPublicKey(): string
    {
        $this->assertNoPartialOverride();
        return $this->resolve($this->module->publicKey, self::SETTING_PUBLIC_KEY);
    }

    public function getEncryptionKey(): Key
    {
        return Key::loadFromAsciiSafeString(
            trim($this->resolve($this->module->encryptionKey, self::SETTING_ENCRYPTION_KEY)),
        );
    }

    public function getKeyId(): string
    {
        return self::keyIdOf($this->getPublicKey());
    }

    /**
     * The public keys as JSON Web Keys (RFC 7517) for the JWKS endpoint: the current one; the next one, so relying
     * parties know it before a rotation; after a rotation the previous one while tokens signed with it can still be
     * valid.
     *
     * @return array<int, array<string, string>>
     */
    public function getJsonWebKeys(): array
    {
        $keys = [$this->getPublicKey()];
        $settings = $this->module->settings;

        if ($this->isOverridden()) {
            if ($this->module->nextPublicKey !== null) {
                $keys[] = $this->resolve($this->module->nextPublicKey, 'nextPublicKey');
            }
        } else {
            $next = $settings->get(self::SETTING_NEXT_PUBLIC_KEY);
            if (!empty($next)) {
                $keys[] = $next;
            }
            $previous = $settings->get(self::SETTING_PREVIOUS_PUBLIC_KEY);
            if (!empty($previous) && (int)$settings->get(self::SETTING_ROTATED_AT) >= time() - $this->module->accessTokenLifetime) {
                $keys[] = $previous;
            }
        }

        return array_map(static function (string $pem): array {
            $rsa = openssl_pkey_get_details(openssl_pkey_get_public($pem))['rsa'];
            return [
                'kty' => 'RSA',
                'use' => 'sig',
                'alg' => 'RS256',
                'kid' => self::keyIdOf($pem),
                'n' => self::base64UrlEncode($rsa['n']),
                'e' => self::base64UrlEncode($rsa['e']),
            ];
        }, $keys);
    }

    /**
     * @return string|null the public key that verifies a token signed under the key id: the current key, or the one
     * before the last rotation
     */
    public function findPublicKey(string $kid): ?string
    {
        $keys = [$this->getPublicKey()];
        if (!$this->isOverridden()) {
            $keys[] = $this->module->settings->get(self::SETTING_PREVIOUS_PUBLIC_KEY);
        }

        foreach ($keys as $key) {
            if (!empty($key) && self::keyIdOf($key) === $kid) {
                return $key;
            }
        }

        return null;
    }

    public function isOverridden(): bool
    {
        return $this->module->privateKey !== null || $this->module->publicKey !== null;
    }

    /**
     * Generates whatever key is not stored yet.
     */
    public function generateIfMissing(): void
    {
        $settings = $this->module->settings;

        foreach ([[self::SETTING_PRIVATE_KEY, self::SETTING_PUBLIC_KEY], [self::SETTING_NEXT_PRIVATE_KEY, self::SETTING_NEXT_PUBLIC_KEY]] as [$private, $public]) {
            if (empty($settings->get($private)) || empty($settings->get($public))) {
                [$privateKey, $publicKey] = self::createKeyPair();
                $settings->set($private, $privateKey);
                $settings->set($public, $publicKey);
            }
        }

        if (empty($settings->get(self::SETTING_ENCRYPTION_KEY))) {
            $settings->set(self::SETTING_ENCRYPTION_KEY, Key::createNewRandomKey()->saveToAsciiSafeString());
        }
    }

    /**
     * Signs with the next key pair from now on, which the JWKS published ahead, and creates a new next one. Access
     * tokens signed with the old key stop validating; refresh tokens (encrypted, not signed) keep working. The old
     * public key stays in the JWKS while ID tokens signed with it can still be valid ({@see getJsonWebKeys()}).
     *
     * @param bool $compromised replaces the current and the next key pair (stored next to each other) at once and
     * drops the old key from the JWKS
     */
    public function rotateKeyPair(bool $compromised = false): void
    {
        $settings = $this->module->settings;

        if ($compromised) {
            $settings->delete(self::SETTING_PREVIOUS_PUBLIC_KEY);
            $settings->delete(self::SETTING_ROTATED_AT);
        } elseif (!empty($settings->get(self::SETTING_PUBLIC_KEY))) {
            $settings->set(self::SETTING_PREVIOUS_PUBLIC_KEY, $settings->get(self::SETTING_PUBLIC_KEY));
            $settings->set(self::SETTING_ROTATED_AT, time());
        }

        $privateKey = $settings->get(self::SETTING_NEXT_PRIVATE_KEY);
        $publicKey = $settings->get(self::SETTING_NEXT_PUBLIC_KEY);
        if ($compromised || empty($privateKey) || empty($publicKey)) {
            [$privateKey, $publicKey] = self::createKeyPair();
        }
        $settings->set(self::SETTING_PRIVATE_KEY, $privateKey);
        $settings->set(self::SETTING_PUBLIC_KEY, $publicKey);

        [$nextPrivateKey, $nextPublicKey] = self::createKeyPair();
        $settings->set(self::SETTING_NEXT_PRIVATE_KEY, $nextPrivateKey);
        $settings->set(self::SETTING_NEXT_PUBLIC_KEY, $nextPublicKey);
    }

    /**
     * @return string[] PEM private key, PEM public key
     */
    public static function createKeyPair(): array
    {
        $resource = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $details = $resource === false ? false : openssl_pkey_get_details($resource);
        if ($resource === false || $details === false || !openssl_pkey_export($resource, $privateKey)) {
            throw new InvalidConfigException('Could not generate the OAuth key pair: ' . (openssl_error_string() ?: 'unknown OpenSSL error'));
        }

        return [$privateKey, $details['key']];
    }

    private static function keyIdOf(string $publicKey): string
    {
        return self::KEY_ID_PREFIX . substr(hash('sha256', $publicKey), 0, 8);
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function assertNoPartialOverride(): void
    {
        if (($this->module->privateKey === null) !== ($this->module->publicKey === null)) {
            throw new InvalidConfigException('The OAuth module: configure both privateKey and publicKey, or neither.');
        }
    }

    private function resolve(?string $override, string $setting): string
    {
        $value = $override ?? $this->module->settings->get($setting);

        if (is_string($value) && str_starts_with($value, 'file://')) {
            $content = @file_get_contents(substr($value, 7));
            if ($content === false) {
                throw new InvalidConfigException("The OAuth key file for '$setting' is not readable.");
            }
            $value = $content;
        }

        if (!is_string($value) || $value === '') {
            throw new InvalidConfigException("The OAuth key '$setting' is missing; run the migrations of the oauth module.");
        }

        return $value;
    }
}
