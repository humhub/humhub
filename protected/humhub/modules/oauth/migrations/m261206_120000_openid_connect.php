<?php

use humhub\components\Migration;
use humhub\modules\oauth\components\KeyStore;
use humhub\modules\oauth\Module;

/**
 * OpenID Connect: what codes and refresh tokens carry for the ID token, the post-logout redirect URIs of clients and
 * the next signing key, published ahead of a rotation.
 */
class m261206_120000_openid_connect extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $this->safeAddColumn('oauth_auth_code', 'openid', $this->boolean()->notNull()->defaultValue(0)->after('grant_id'));
        $this->safeAddColumn('oauth_auth_code', 'nonce', $this->string(255)->null()->after('openid'));
        $this->safeAddColumn('oauth_auth_code', 'auth_time', $this->integer()->null()->after('nonce'));

        $this->safeAddColumn('oauth_refresh_token', 'openid', $this->boolean()->notNull()->defaultValue(0)->after('access_token_id'));
        $this->safeAddColumn('oauth_refresh_token', 'auth_time', $this->integer()->null()->after('openid'));

        $this->safeAddColumn('oauth_client', 'post_logout_redirect_uris', $this->text()->null()->after('redirect_uris'));

        Module::instance()->getKeyStore()->generateIfMissing();
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $this->safeDropColumn('oauth_client', 'post_logout_redirect_uris');
        $this->safeDropColumn('oauth_refresh_token', 'auth_time');
        $this->safeDropColumn('oauth_refresh_token', 'openid');
        $this->safeDropColumn('oauth_auth_code', 'auth_time');
        $this->safeDropColumn('oauth_auth_code', 'nonce');
        $this->safeDropColumn('oauth_auth_code', 'openid');

        $settings = Module::instance()->settings;
        $settings->delete(KeyStore::SETTING_NEXT_PRIVATE_KEY);
        $settings->delete(KeyStore::SETTING_NEXT_PUBLIC_KEY);
    }
}
