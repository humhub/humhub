<?php

namespace humhub\modules\ldap\services;

use humhub\modules\ldap\connection\LdapClient;
use humhub\modules\ldap\connection\LdapConnectionConfig;
use humhub\modules\ldap\helpers\LdapHelper;
use humhub\modules\ldap\Module;
use LdapRecord\Connection;
use LdapRecord\Query\Builder;
use Yii;

/**
 * LdapService is the connection and query layer for a single LDAP connection.
 *
 * Stateless w.r.t. AuthClients or UserSources — receives all parameters via
 * LdapConnectionConfig. Obtain instances from {@see LdapConnectionRegistry}.
 *
 * @since 1.19 the constructor takes LdapConnectionConfig (was LdapAuth before)
 */
class LdapService
{
    public Connection $connection;

    private ?string $userSearchError = null;

    public function __construct(public readonly LdapConnectionConfig $config)
    {
        $this->ldapConnect();
    }

    private function ldapConnect(): void
    {
        $this->connection = new Connection([
            'hosts' => [$this->config->hostname],
            'port' => $this->config->port,
            'username' => $this->config->bindUsername,
            'password' => $this->config->bindPassword,
            'base_dn' => $this->config->baseDn,
            'use_tls' => $this->config->useSsl,
            'use_starttls' => $this->config->useStartTls,
            'use_sasl' => false,
            'timeout' => $this->config->networkTimeout,
            'options' => [
                LDAP_OPT_X_TLS_REQUIRE_CERT => $this->config->disableCertificateChecking
                    ? LDAP_OPT_X_TLS_NEVER
                    : LDAP_OPT_X_TLS_DEMAND,
            ],
        ], new LdapClient());
        $this->connection->connect();
    }

    public function attemptAuth(string $username, string $password): ?string
    {
        $userDn = $this->getUserDn($username);
        if ($userDn === null || !$this->connection->auth()->attempt($userDn, $password)) {
            return null;
        }

        // Reconnect with the bind user after a successful user auth
        $this->ldapConnect();

        return $userDn;
    }

    public function countUsers(): int
    {
        $query = $this->connection->query()
            ->select('dn')
            ->rawFilter(LdapHelper::normalizeFilter($this->config->userFilter));

        return count($this->fetchAll($query));
    }

    public function getUserDn(string $usernameOrEmail): ?string
    {
        $result = $this->connection->query()
            ->select('dn')
            ->rawFilter(LdapHelper::normalizeFilter($this->config->userFilter))
            ->orFilter(function ($query) use ($usernameOrEmail): void {
                $query->where($this->config->usernameAttribute, '=', $usernameOrEmail)
                    ->where($this->config->emailAttribute, '=', $usernameOrEmail);
            })
            ->first();

        return $result['dn'] ?? null;
    }

    /**
     * Returns all LDAP user entries (cleaned, without DN suppression).
     * Caller is responsible for normalisation into HumHub user attribute maps.
     *
     * The list can be empty or incomplete, see {@see getUserSearchError()}.
     *
     * @return array<array{dn: string, ...}> raw entries, one per user
     */
    public function getAllUserEntries(): array
    {
        $query = $this->connection->query()
            ->in($this->config->baseDn)
            ->rawFilter(LdapHelper::normalizeFilter($this->config->userFilter))
            ->select($this->getQueriedAttributes());

        $ldap = $this->connection->getLdapConnection();
        if ($ldap instanceof LdapClient) {
            $ldap->resetSearchError();
        }

        $entities = $this->fetchAll($query);
        $this->userSearchError = $ldap instanceof LdapClient ? $ldap->getSearchError() : null;

        $entries = [];
        foreach ($entities as $entity) {
            $dn = strtolower((string)$entity['dn']);
            foreach ($this->config->ignoredDNs as $ignoredDN) {
                if (!empty($ignoredDN) && str_starts_with($dn, strtolower($ignoredDN))) {
                    continue 2;
                }
            }

            $entries[] = LdapHelper::cleanLdapResponse($entity);
        }

        return $entries;
    }

    /**
     * Returns the error of the last {@see getAllUserEntries()} call if its search was not completed
     * successfully on every page, e.g. because of a missing base DN or a size limit of the server.
     *
     * @since 1.19.7
     */
    public function getUserSearchError(): ?string
    {
        return $this->userSearchError;
    }

    public function getEntry(string $dn, ?array $attributes = null): ?array
    {
        $attributes ??= $this->getQueriedAttributes();

        $result = $this->connection->query()
            ->select($attributes)
            ->setDn($dn)
            ->first();

        return $result !== null ? LdapHelper::cleanLdapResponse($result) : null;
    }

    public function getDnList(string $searchQuery): array
    {
        $results = [];
        $query = $this->connection->query()
            ->select('dn')
            ->rawFilter($searchQuery);

        foreach ($this->fetchAll($query) as $entity) {
            $results[] = strtolower((string) $entity['dn']);
        }

        return $results;
    }

    private function getQueriedAttributes(): array
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('ldap');
        $extra = $this->config->queriedAttributes ?? $module->queriedAttributes;

        return array_merge(['*', 'dn'], $extra);
    }

    /**
     * Runs the query paginated, or as a single plain search when the page size is 0.
     */
    private function fetchAll(Builder $query): array
    {
        $pageSize = $this->getPageSize();

        return $pageSize > 0 ? $query->paginate($pageSize) : $query->get();
    }

    private function getPageSize(): int
    {
        if ($this->config->pageSize !== null) {
            return $this->config->pageSize;
        }
        /** @var Module $module */
        $module = Yii::$app->getModule('ldap');
        return $module->pageSize;
    }
}
