<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2027 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\ldap\connection;

use LdapRecord\Ldap;

/**
 * LdapClient remembers searches which were not completed successfully.
 *
 * LdapRecord ignores some errors (e.g. "No such object" and "Size limit exceeded") and
 * returns an empty or partial result instead. A paginated query runs one search per
 * page, so the result code is checked after each of them.
 *
 * @since 1.19.7
 */
class LdapClient extends Ldap
{
    private ?string $searchError = null;

    /**
     * @inheritdoc
     */
    public function search(string $dn, string $filter, array $attributes, bool $onlyAttributes = false, int $size = 0, int $time = 0, int $deref = LDAP_DEREF_NEVER, ?array $controls = null): mixed
    {
        $result = parent::search($dn, $filter, $attributes, $onlyAttributes, $size, $time, $deref, $controls);

        $errorCode = (int)$this->errNo();
        if ($errorCode !== 0) {
            $this->searchError ??= $this->err2Str($errorCode) . ' (' . $errorCode . ')';
        }

        return $result;
    }

    /**
     * Returns the first error since the last reset, or null if all searches were completed successfully.
     */
    public function getSearchError(): ?string
    {
        return $this->searchError;
    }

    public function resetSearchError(): void
    {
        $this->searchError = null;
    }
}
