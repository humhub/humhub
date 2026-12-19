<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\models\forms;

use humhub\modules\oauth\components\ScopeRegistry;
use humhub\modules\oauth\models\Client;
use humhub\modules\oauth\models\Scope;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use Yii;
use yii\base\Model;

/**
 * Creating and editing an OAuth client. One scenario per client type: `admin` for the clients
 * administrators register.
 *
 * @since 1.20
 */
class ClientForm extends Model
{
    public const SCENARIO_ADMIN = 'admin';

    public $name;
    public $description;
    public $confidential = false;
    public $redirectUris = '';
    public $postLogoutRedirectUris = '';
    public $scopes = [];
    public $skipConsent = false;
    public $isActive = true;
    public $restrictToGroups = false;
    public $groupIds = [];

    private ?string $secret = null;
    private ?array $groupOptions = null;

    public function __construct(public readonly Client $client, private readonly User $actor, $config = [])
    {
        parent::__construct($config);
    }

    public function init()
    {
        parent::init();

        if (!$this->client->isNewRecord) {
            $this->name = $this->client->name;
            $this->description = $this->client->description;
            $this->confidential = $this->client->isConfidential();
            $this->redirectUris = implode("\n", $this->client->getRedirectUris());
            $this->postLogoutRedirectUris = implode("\n", $this->client->getPostLogoutRedirectUris());
            // Scopes no longer offered would block saving
            $this->scopes = array_values(array_intersect($this->client->getAllowedScopes(), array_keys($this->getScopeOptions())));
            $this->skipConsent = (bool)$this->client->skip_consent;
            $this->isActive = (bool)$this->client->is_active;
            $groupIds = $this->client->getGroupIds();
            $this->restrictToGroups = $groupIds !== null;
            // Groups deleted since are not offered: saving then asks for a selection, the client stays restricted
            $this->groupIds = array_values(array_filter($groupIds ?? [], fn(int $id): bool => isset($this->getGroupOptions()[$id])));
        }
    }

    public function scenarios(): array
    {
        return [
            self::SCENARIO_ADMIN => ['name', 'description', 'redirectUris', 'postLogoutRedirectUris', 'scopes', 'confidential', 'skipConsent', 'isActive', 'restrictToGroups', 'groupIds'],
        ];
    }

    public function rules(): array
    {
        return [
            [['name', 'redirectUris'], 'required'],
            ['scopes', 'required', 'when' => fn(): bool => !$this->hasLockedFullAccess()],
            ['name', 'string', 'max' => 100],
            ['description', 'string', 'max' => 1000],
            [['confidential', 'skipConsent', 'isActive', 'restrictToGroups'], 'boolean'],
            ['scopes', 'each', 'rule' => ['in', 'range' => array_keys($this->getScopeOptions())]],
            ['skipConsent', 'validateSkipConsent'],
            ['redirectUris', 'validateRedirectUris'],
            ['postLogoutRedirectUris', 'validatePostLogoutRedirectUris'],
            ['groupIds', 'each', 'rule' => ['in', 'range' => array_keys($this->getGroupOptions())]],
            ['groupIds', 'validateGroupIds', 'skipOnEmpty' => false],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'name' => Yii::t('OauthModule.base', 'Name'),
            'description' => Yii::t('OauthModule.base', 'Description'),
            'confidential' => Yii::t('OauthModule.base', 'Confidential client (has a secret, e.g. a server application)'),
            'redirectUris' => Yii::t('OauthModule.base', 'Redirect URIs (one per line)'),
            'postLogoutRedirectUris' => Yii::t('OauthModule.base', 'Post-logout redirect URIs (one per line)'),
            'scopes' => Yii::t('OauthModule.base', 'Allowed access'),
            'skipConsent' => Yii::t('OauthModule.base', 'Trusted: skip the consent page'),
            'isActive' => Yii::t('OauthModule.base', 'Active'),
            'restrictToGroups' => Yii::t('OauthModule.base', 'Only for members of these groups'),
            'groupIds' => Yii::t('OauthModule.base', 'Groups'),
        ];
    }

    /**
     * `full` covers every other scope, so it is stored alone. Disabled checkboxes are not
     * submitted, so the form cannot be relied on for that.
     */
    public function beforeValidate()
    {
        if (is_array($this->scopes) && in_array(ScopeRegistry::FULL, $this->scopes, true)) {
            $this->scopes = [ScopeRegistry::FULL];
        }

        return parent::beforeValidate();
    }

    /**
     * Whether `full` and skipping the consent can be set: only by system administrators.
     */
    public function canSetPrivileged(): bool
    {
        return $this->scenario === self::SCENARIO_ADMIN && $this->actor->isSystemAdmin();
    }

    /**
     * Whether the client has `full`, which the current actor cannot change: it stays when they edit the client.
     */
    public function hasLockedFullAccess(): bool
    {
        return !$this->canSetPrivileged() && in_array(ScopeRegistry::FULL, $this->client->getAllowedScopes(), true);
    }

    /**
     * @return array<string, string> scope id => label, as allowed in the current scenario; `openid` is allowed for
     * every client and not offered
     */
    public function getScopeOptions(): array
    {
        $ids = array_diff(array_keys(ScopeRegistry::getScopes()), [ScopeRegistry::OPENID]);
        if (!$this->canSetPrivileged()) {
            $ids = array_diff($ids, [ScopeRegistry::FULL]);
        }

        $options = [];
        foreach ($ids as $id) {
            if (($scope = ScopeRegistry::get($id)) instanceof Scope) {
                $options[$id] = $scope->label;
            }
        }

        return $options;
    }

    public function validateSkipConsent(string $attribute): void
    {
        if (!$this->canSetPrivileged() && (bool)$this->skipConsent !== (bool)$this->client->skip_consent) {
            $this->addError($attribute, Yii::t('OauthModule.base', 'Only system administrators can change this.'));
        }
    }

    /**
     * @return array<int, string> group id => name
     */
    public function getGroupOptions(): array
    {
        return $this->groupOptions ??= array_map('strval', Group::find()
            ->select(['name', 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->indexBy('id')
            ->column());
    }

    public function validateGroupIds(string $attribute): void
    {
        if ($this->restrictToGroups && $this->getSelectedGroupIds() === []) {
            $this->addError($attribute, Yii::t('OauthModule.base', 'Select at least one group.'));
        }
    }

    /**
     * @return int[]
     */
    private function getSelectedGroupIds(): array
    {
        $ids = is_array($this->groupIds) ? array_filter($this->groupIds, 'is_numeric') : [];
        return array_values(array_unique(array_map('intval', $ids)));
    }

    public function validateRedirectUris(string $attribute): void
    {
        if (!is_string($this->redirectUris) || $this->getRedirectUriList() === []) {
            $this->addError($attribute, Yii::t('OauthModule.base', 'Enter at least one redirect URI.'));
            return;
        }

        foreach ($this->getRedirectUriList() as $uri) {
            if (!self::isAllowedRedirectUri($uri, (bool)$this->confidential)) {
                $this->addError($attribute, Yii::t('OauthModule.base', 'Not allowed: {uri}', ['uri' => $uri]));
            }
        }
    }

    /**
     * Optional; the same rules as for redirect URIs.
     */
    public function validatePostLogoutRedirectUris(string $attribute): void
    {
        if (!is_string($this->postLogoutRedirectUris)) {
            $this->addError($attribute, Yii::t('OauthModule.base', 'Invalid input.'));
            return;
        }

        foreach (self::parseUriList($this->postLogoutRedirectUris) as $uri) {
            if (!self::isAllowedRedirectUri($uri, (bool)$this->confidential)) {
                $this->addError($attribute, Yii::t('OauthModule.base', 'Not allowed: {uri}', ['uri' => $uri]));
            }
        }
    }

    /**
     * https, loopback http (any port) and, for public clients, reverse-domain private-use schemes.
     */
    public static function isAllowedRedirectUri(string $uri, bool $confidential): bool
    {
        if (preg_match('/[\s\x00-\x1F\x7F]/', $uri) || str_contains($uri, '#')) {
            return false;
        }

        $parts = parse_url($uri);
        if ($parts === false || empty($parts['scheme']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme']);
        if ($scheme === 'https') {
            return self::isValidHost($parts['host'] ?? '');
        }
        if ($scheme === 'http') {
            // parse_url() keeps the brackets of IPv6 hosts
            return in_array($parts['host'] ?? '', ['127.0.0.1', '[::1]'], true);
        }

        // Private-use scheme in reverse-domain form, e.g. com.example.app:/callback
        return !$confidential
            && preg_match('/^[a-z][a-z0-9-]*(\.[a-z0-9-]+)+$/', $scheme) === 1
            && (!isset($parts['host']) || self::isValidHost($parts['host']));
    }

    private static function isValidHost(string $host): bool
    {
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            return filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        }

        return $host !== ''
            && (filter_var($host, FILTER_VALIDATE_IP) !== false
                || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false);
    }

    /**
     * @return string[]
     */
    public function getRedirectUriList(): array
    {
        return is_string($this->redirectUris) ? self::parseUriList($this->redirectUris) : [];
    }

    /**
     * @return string[] the URIs of a field, one per line
     */
    private static function parseUriList(string $value): array
    {
        $uris = array_filter(array_map('trim', preg_split('/\R/', $value)));

        // The scheme is case-insensitive; the exact match at the authorization endpoint is not
        $uris = array_map(
            static fn(string $uri): ?string => preg_replace_callback('/^[A-Za-z][A-Za-z0-9+.-]*:/', static fn(array $m): string => strtolower($m[0]), $uri),
            $uris,
        );

        return array_values(array_unique($uris));
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $client = $this->client;
        if ($client->isNewRecord) {
            $client->client_id = bin2hex(random_bytes(16));
            $client->type = Client::TYPE_ADMIN;
            $client->created_by = $this->actor->id;
            $client->created_at = time();
            $client->skip_consent = 0;
            $client->is_active = 1;
        }

        $client->name = $this->name;
        $client->description = $this->description ?: null;
        $client->redirect_uris = json_encode($this->getRedirectUriList());
        $postLogoutUris = is_string($this->postLogoutRedirectUris) ? self::parseUriList($this->postLogoutRedirectUris) : [];
        $client->post_logout_redirect_uris = $postLogoutUris === [] ? null : json_encode($postLogoutUris);
        // `full` set by a system administrator stays when someone else edits the client
        $scopes = $this->hasLockedFullAccess() ? [ScopeRegistry::FULL] : array_values((array)$this->scopes);
        $client->scopes = json_encode(array_values(array_unique($scopes)));
        $client->is_active = $this->isActive ? 1 : 0;
        $client->group_ids = $this->restrictToGroups ? json_encode($this->getSelectedGroupIds()) : null;
        if ($this->canSetPrivileged()) {
            $client->skip_consent = $this->skipConsent ? 1 : 0;
        }

        if ($this->confidential && $client->secret_hash === null) {
            $this->generateSecret();
        } elseif (!$this->confidential) {
            $client->secret_hash = null;
        }

        return $client->save(false);
    }

    /**
     * Sets a new secret; it is readable once via [[getSecret()]]. The caller saves the client.
     */
    public function generateSecret(): void
    {
        $this->secret = $this->client->generateSecret();
    }

    /**
     * @return string|null the secret set by this form, null if none was set
     */
    public function getSecret(): ?string
    {
        return $this->secret;
    }
}
