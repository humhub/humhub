<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\components;

use humhub\modules\admin\Module as AdminModule;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\user\models\User as UserModel;
use Yii;
use yii\base\Component;

/**
 * Impersonation holds the state and configuration of an impersonation session, in which an
 * administrator temporarily takes over another user's identity.
 *
 * Private content (content with non-public visibility, private spaces, and module data guarded by
 * [[\humhub\components\access\ControllerAccess::RULE_DENY_IMPERSONATED]]) can be hidden from the
 * impersonating user while an impersonation is active, see [[$allowPrivateContentAccess]].
 *
 * The impersonation state is bound to the session and fails closed: the impersonated identity never
 * receives an auto-login cookie, and ending an impersonation whose impersonator can no longer be
 * resolved logs the session out instead of silently continuing as the impersonated user.
 *
 * An impersonation lasts only as long as the impersonator may start it, see [[check()]].
 *
 * Configuration example (`config/web.php`):
 *
 * ```php
 * 'components' => [
 *     'user' => [
 *         'impersonation' => [
 *             'allowPrivateContentAccess' => false, // hide private content while impersonating
 *             'log' => false,
 *         ],
 *     ],
 * ],
 * ```
 *
 * @since 1.19
 */
class Impersonation extends Component
{
    /**
     * Session key holding the impersonator's user id, a hash of their auth key and the remembered auto-login cookie duration.
     */
    public const SESSION_KEY = 'impersonator';

    /**
     * @var bool whether the impersonating user keeps access to private content. Disable it to hide
     * private content and private spaces while impersonating.
     * @since 1.19.1 enabled by default (as before 1.19)
     */
    public bool $allowPrivateContentAccess = true;

    /**
     * @var bool whether each started impersonation is written to the log (category `user`),
     * naming the impersonating and the impersonated user
     */
    public bool $log = true;

    /**
     * @var User|null the user component this impersonation state belongs to, defaults to `Yii::$app->user`
     */
    public ?User $user = null;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();

        if (!$this->user instanceof \humhub\modules\user\components\User) {
            $this->user = Yii::$app->user;
        }
    }

    /**
     * Determines if the current session is an impersonation.
     *
     * This only relies on the session marker, so it stays `true` even when the impersonator
     * can no longer be resolved, see [[stop()]].
     *
     * A session-authenticated API request counts as a session even though its user component
     * is session-less (`enableSession = false`, so a token login can never write into the
     * browser session) — otherwise the private-content restriction below would silently not
     * apply to the platform's own frontend calling the API while impersonating. See
     * [[User::isSessionBased()]].
     */
    public function isActive(): bool
    {
        return $this->user->isSessionBased()
            && !$this->user->getIsGuest()
            && Yii::$app->has('session')
            && Yii::$app->session->has(self::SESSION_KEY);
    }

    /**
     * Determines if the current session may access private content.
     * Only `false` while an impersonation is active and [[$allowPrivateContentAccess]] is disabled.
     */
    public function canAccessPrivateContent(): bool
    {
        return $this->allowPrivateContentAccess || !$this->isActive();
    }

    /**
     * Returns the impersonating admin user, if it can be resolved: the user must still be enabled, and its
     * login must not have been revoked since the impersonation started, e.g. by a password change.
     */
    public function getImpersonator(): ?UserModel
    {
        if (!$this->isActive()) {
            return null;
        }

        $data = Yii::$app->session->get(self::SESSION_KEY);
        $id = is_array($data) ? ($data['id'] ?? null) : null;
        $authKeyHash = is_array($data) ? ($data['authKeyHash'] ?? null) : null;

        $impersonator = $id === null
            ? null
            : UserModel::findOne(['id' => $id, 'status' => UserModel::STATUS_ENABLED]);

        return $impersonator !== null && is_string($authKeyHash) && hash_equals($authKeyHash, self::hashAuthKey($impersonator))
            ? $impersonator
            : null;
    }

    /**
     * Determines if the current user is allowed to impersonate the given user:
     * impersonation must be enabled ([[AdminModule::$allowUserImpersonate]]), the given user must not
     * be the current user, the current user must hold every admin permission of the given user
     * (e.g. only a System Administrator impersonates a System Administrator, see
     * [[UserModel::holdsAdminPermissionsOf()]]), and the current user needs the `ManageUsers` permission.
     */
    public function canStart(UserModel $user): bool
    {
        if ($this->isActive() || $this->user->getIsGuest()) {
            return false;
        }

        return $this->isAllowed($this->user->getIdentity(), $user);
    }

    /**
     * Ends the impersonation if the impersonator may no longer continue it. It is checked on every
     * request, see [[User::renewAuthStatus()]].
     *
     * - The session is logged out if the impersonator can no longer be resolved, see [[getImpersonator()]].
     * - The session switches back to the impersonator if the impersonator may no longer impersonate the
     *   user, e.g. after losing the `ManageUsers` permission, see [[canStart()]].
     *
     * @since 1.20
     */
    public function check(): void
    {
        if (!$this->isActive()) {
            return;
        }

        $impersonator = $this->getImpersonator();
        if (!$impersonator instanceof UserModel || !$this->isAllowed($impersonator, $this->user->getIdentity())) {
            $this->stop();
        }
    }

    private static function hashAuthKey(UserModel $user): string
    {
        return hash('sha256', (string)$user->getAuthKey());
    }

    private function isAllowed(UserModel $impersonator, UserModel $user): bool
    {
        /** @var AdminModule $adminModule */
        $adminModule = Yii::$app->getModule('admin');

        return $adminModule->allowUserImpersonate
            && $user->id != $impersonator->id
            // Impersonating must not give admin permissions the impersonator lacks - keep this
            // in sync with UserController::checkUserAccess(), which enforces the same rule server-side.
            && $impersonator->holdsAdminPermissionsOf($user)
            && (new PermissionManager(['subject' => $impersonator]))->can(ManageUsers::class);
    }

    /**
     * Starts impersonating the given user.
     *
     * @return bool whether the impersonation has been started
     */
    public function start(UserModel $user): bool
    {
        if (!$this->canStart($user)) {
            return false;
        }

        $impersonator = $this->user->getIdentity();

        if ($this->log) {
            Yii::warning(sprintf(
                'User "%s" (ID: %d) impersonates user "%s" (ID: %d).',
                $impersonator->displayName,
                $impersonator->id,
                $user->displayName,
                $user->id,
            ), 'user');
        }

        Yii::$app->session->set(self::SESSION_KEY, [
            'id' => $impersonator->id,
            // Ties the impersonation to the impersonator's login, see getImpersonator()
            'authKeyHash' => self::hashAuthKey($impersonator),
            // Restored in stop() — the impersonated identity itself never gets an auto-login cookie
            'duration' => $this->user->getAuthCookieDuration(),
        ]);
        $this->user->switchIdentity($user);

        return true;
    }

    /**
     * Stops the impersonation and switches back to the impersonator's identity.
     *
     * If the impersonator can no longer be resolved (deleted, disabled, its login revoked e.g. by a
     * password change, or the session predates HumHub 1.20), the user is logged out instead of
     * silently continuing the session.
     *
     * @return bool whether an impersonation was active
     */
    public function stop(): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        $data = Yii::$app->session->get(self::SESSION_KEY);
        $impersonator = $this->getImpersonator();

        Yii::$app->session->remove(self::SESSION_KEY);

        if (!$impersonator instanceof UserModel) {
            $this->user->logout();
        } else {
            $this->user->switchIdentity($impersonator, is_array($data) ? (int)($data['duration'] ?? 0) : 0);
        }

        return true;
    }
}
