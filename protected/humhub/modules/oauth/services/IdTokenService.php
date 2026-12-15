<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\services;

use DateTimeImmutable;
use DateTimeInterface;
use humhub\modules\oauth\Module;
use humhub\modules\user\models\User;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Validator;
use Throwable;

/**
 * Issues the ID tokens of OpenID Connect and reads them back as `id_token_hint`, see `docs/develop/concept-oauth.md`
 * "OpenID Connect".
 *
 * @since 1.20
 */
class IdTokenService
{
    /**
     * @param string[] $scopes the effective scopes of the grant, they decide the userinfo claims
     * @param int|null $authTime when the user authenticated; omitted when unknown
     * @param string|null $nonce the `nonce` of the authorization request
     * @return string the signed ID token
     */
    public function create(User $user, string $clientId, array $scopes, DateTimeInterface $expiresAt, ?int $authTime = null, ?string $nonce = null): string
    {
        $module = Module::instance();
        $keyStore = $module->getKeyStore();
        $configuration = Configuration::forAsymmetricSigner(
            new Sha256(),
            InMemory::plainText($keyStore->getPrivateKey()),
            InMemory::plainText($keyStore->getPublicKey()),
        );

        $claims = (new UserinfoService())->getClaims($user, $scopes);

        // Whole seconds: the claims are NumericDates
        $builder = $configuration->builder()
            ->withHeader('kid', $keyStore->getKeyId())
            ->issuedBy($module->getIssuer())
            ->relatedTo($claims['sub'])
            ->permittedFor($clientId)
            ->issuedAt(new DateTimeImmutable('@' . time()))
            ->expiresAt(new DateTimeImmutable('@' . $expiresAt->getTimestamp()));

        if ($authTime !== null) {
            $builder = $builder->withClaim('auth_time', $authTime);
        }
        if ($nonce !== null) {
            $builder = $builder->withClaim('nonce', $nonce);
        }
        unset($claims['sub']);
        foreach ($claims as $name => $value) {
            $builder = $builder->withClaim($name, $value);
        }

        return $builder->getToken($configuration->signer(), $configuration->signingKey())->toString();
    }

    /**
     * Reads an ID token this server issued, as `id_token_hint`: signed with the current key or the one before the
     * last rotation, by this issuer. An expired token is accepted, it only names the user.
     *
     * @return array{sub: string, aud: string[]}|null its subject and audiences; null when it does not verify
     */
    public function parseHint(string $token): ?array
    {
        try {
            $parsed = (new Parser(new JoseEncoder()))->parse($token);
            $kid = $parsed->headers()->get('kid');
            $publicKey = is_string($kid) ? Module::instance()->getKeyStore()->findPublicKey($kid) : null;
            if (!$parsed instanceof UnencryptedToken || $publicKey === null || !(new Validator())->validate(
                $parsed,
                new SignedWith(new Sha256(), InMemory::plainText($publicKey)),
                new IssuedBy(Module::instance()->getIssuer()),
            )) {
                return null;
            }
        } catch (Throwable) {
            return null;
        }

        $sub = $parsed->claims()->get('sub');
        $aud = $parsed->claims()->get('aud', []);

        return is_string($sub) ? ['sub' => $sub, 'aud' => array_values(array_filter((array)$aud, 'is_string'))] : null;
    }
}
