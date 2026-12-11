<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\tests\codeception\unit;

use humhub\modules\oauth\components\KeyStore;
use humhub\modules\oauth\models\Client;
use humhub\modules\oauth\Module;
use yii\base\InvalidConfigException;
use tests\codeception\_support\HumHubDbTestCase;

class KeyStoreTest extends HumHubDbTestCase
{
    protected function _before()
    {
        parent::_before();

        // The settings fixture is reset per test and drops the keys the migration stored
        Module::instance()->getKeyStore()->generateIfMissing();
    }

    public function testKeysAndTheSystemClient(): void
    {
        $keyStore = Module::instance()->getKeyStore();

        $this->assertStringStartsWith('-----BEGIN PRIVATE KEY-----', $keyStore->getPrivateKey());
        $this->assertStringStartsWith('-----BEGIN PUBLIC KEY-----', $keyStore->getPublicKey());
        $this->assertMatchesRegularExpression('/^hh-[0-9a-f]{8}$/', $keyStore->getKeyId());
        $keyStore->getEncryptionKey();

        $client = Client::findByClientId(Client::SYSTEM_CLIENT_ID);
        $this->assertInstanceOf(\humhub\modules\oauth\models\Client::class, $client);
        $this->assertSame(Client::TYPE_SYSTEM, $client->type);
        $this->assertFalse($client->isConfidential());
        $this->assertSame(['com.humhub.app:/oauth/callback'], $client->getRedirectUris());
    }

    public function testRotationChangesTheKeyIdAndKeepsTheEncryptionKey(): void
    {
        $keyStore = Module::instance()->getKeyStore();
        $kid = $keyStore->getKeyId();
        $encryptionKey = $keyStore->getEncryptionKey()->saveToAsciiSafeString();

        $keyStore->rotateKeyPair();

        $this->assertNotSame($kid, $keyStore->getKeyId());
        $this->assertSame($encryptionKey, $keyStore->getEncryptionKey()->saveToAsciiSafeString());
    }

    public function testJsonWebKeysPublishThePublicKey(): void
    {
        $keyStore = Module::instance()->getKeyStore();
        $rsa = openssl_pkey_get_details(openssl_pkey_get_public($keyStore->getPublicKey()))['rsa'];

        $keys = array_slice($keyStore->getJsonWebKeys(), 0, 1);

        $this->assertSame([[
            'kty' => 'RSA',
            'use' => 'sig',
            'alg' => 'RS256',
            'kid' => $keyStore->getKeyId(),
            'n' => rtrim(strtr(base64_encode($rsa['n']), '+/', '-_'), '='),
            'e' => rtrim(strtr(base64_encode($rsa['e']), '+/', '-_'), '='),
        ]], $keys);
    }

    public function testTheNextKeyIsPublishedAheadOfTheRotation(): void
    {
        $keyStore = Module::instance()->getKeyStore();

        $kids = array_column($keyStore->getJsonWebKeys(), 'kid');

        $this->assertCount(2, $kids);
        $this->assertSame($keyStore->getKeyId(), $kids[0]);
        $this->assertNotSame($kids[0], $kids[1]);
    }

    public function testRotationPromotesTheNextKeyAndKeepsThePreviousWhileItsTokensAreValid(): void
    {
        $keyStore = Module::instance()->getKeyStore();
        [$currentKid, $nextKid] = array_column($keyStore->getJsonWebKeys(), 'kid');

        $keyStore->rotateKeyPair();

        $kids = array_column($keyStore->getJsonWebKeys(), 'kid');
        $this->assertSame($nextKid, $keyStore->getKeyId(), 'relying parties know the new key already');
        $this->assertCount(3, $kids);
        $this->assertSame([$nextKid, $currentKid], [$kids[0], $kids[2]]);
        $this->assertNotContains($kids[1], [$currentKid, $nextKid], 'a new next key');

        // Once every token signed with it has expired, the previous key is gone
        Module::instance()->settings->set(KeyStore::SETTING_ROTATED_AT, time() - Module::instance()->accessTokenLifetime - 1);
        $this->assertSame([$kids[0], $kids[1]], array_column($keyStore->getJsonWebKeys(), 'kid'));
    }

    public function testRotationAfterACompromiseReplacesEveryKey(): void
    {
        $keyStore = Module::instance()->getKeyStore();
        $oldKids = array_column($keyStore->getJsonWebKeys(), 'kid');

        $keyStore->rotateKeyPair(compromised: true);

        $kids = array_column($keyStore->getJsonWebKeys(), 'kid');
        $this->assertCount(2, $kids);
        $this->assertSame([], array_intersect($oldKids, $kids));
        $this->assertNull($keyStore->findPublicKey($oldKids[0]));
    }

    public function testThePublicKeyOfATokenIsFoundByItsKeyId(): void
    {
        $keyStore = Module::instance()->getKeyStore();
        $kid = $keyStore->getKeyId();
        $publicKey = $keyStore->getPublicKey();

        $this->assertSame($publicKey, $keyStore->findPublicKey($kid));

        // Tokens signed before a rotation still verify, also after the window of the JWKS
        $keyStore->rotateKeyPair();
        Module::instance()->settings->set(KeyStore::SETTING_ROTATED_AT, time() - 86400);
        $this->assertSame($publicKey, $keyStore->findPublicKey($kid));
        $this->assertNull($keyStore->findPublicKey('hh-00000000'));
    }

    public function testModulePropertiesOverrideTheStoredKeys(): void
    {
        [$privateKey, $publicKey] = KeyStore::createKeyPair();
        $file = tempnam(sys_get_temp_dir(), 'oauth');
        file_put_contents($file, $publicKey);

        $module = Module::instance();
        $module->privateKey = $privateKey;
        $module->publicKey = 'file://' . $file;

        try {
            $keyStore = new KeyStore($module);
            $this->assertSame($privateKey, $keyStore->getPrivateKey());
            $this->assertSame($publicKey, $keyStore->getPublicKey());
            $this->assertTrue($keyStore->isOverridden());
            $this->assertSame([$keyStore->getKeyId()], array_column($keyStore->getJsonWebKeys(), 'kid'));

            // The next key is published ahead of a rotation done outside
            [, $nextPublicKey] = KeyStore::createKeyPair();
            $module->nextPublicKey = $nextPublicKey;
            $this->assertCount(2, $keyStore->getJsonWebKeys());
        } finally {
            $module->privateKey = null;
            $module->publicKey = null;
            $module->nextPublicKey = null;
            unlink($file);
        }
    }

    public function testPartialOverrideThrows(): void
    {
        $module = Module::instance();
        $module->privateKey = 'file:///nonexistent';

        try {
            $this->expectException(InvalidConfigException::class);
            (new KeyStore($module))->getPublicKey();
        } finally {
            $module->privateKey = null;
        }
    }
}
