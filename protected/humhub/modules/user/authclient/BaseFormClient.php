<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2016 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\authclient;

use humhub\modules\user\authclient\interfaces\PasswordAuth;
use humhub\modules\user\models\User;
use humhub\modules\user\Module;
use Yii;
use yii\base\NotSupportedException;
use humhub\modules\user\models\forms\Login;

/**
 * Base class for AuthClients using the Login Form.
 *
 * Implements {@see PasswordAuth} so the form path can identify password
 * clients via a stable marker (rather than the historical class hierarchy).
 *
 * @since 1.1
 * @since 1.19 — renamed from BaseFormAuth.
 */
class BaseFormClient extends \yii\authclient\BaseClient implements PasswordAuth
{
    /**
     * @var Login the login form model
     */
    public $login;

    /**
     * @var User User from submitted login form (by username, without password)
     */
    private ?User $loginUser = null;

    /**
     * @inheritdoc
     */
    protected function initUserAttributes()
    {
        return [];
    }

    /**
     * @inheritdoc
     *
     * Default throws — concrete subclasses (Password, LdapAuth, …) override.
     */
    public function authenticate(string $username, string $password): bool
    {
        throw new NotSupportedException('Method "' . static::class . '::' . __FUNCTION__ . '" not implemented.');
    }

    /**
     * Find user by passed username from login form
     *
     * @return User|null
     */
    public function getUserByLogin()
    {
        if (!$this->loginUser instanceof User) {
            $this->loginUser = ($this->login instanceof Login)
                ? $this->findUserByLogin((string) $this->login->username)
                : null;
        }

        return $this->loginUser;
    }

    /**
     * Finds the user a login (username or email) belongs to, among the users of
     * the user source this client authenticates.
     *
     * @since 1.19.1
     */
    protected function findUserByLogin(string $login): ?User
    {
        return User::find()
            ->where(['username' => $login])
            ->orWhere(['email' => $login])
            ->andWhere(['user_source' => $this->id])
            ->one();
    }

    /**
     * How much seconds current user (who tried to log in by this client auth form) is delayed for login action
     *
     * @return int
     * @since 1.8
     */
    public function getDelayedLoginTime()
    {
        return $this->getUserByLogin()
            ? $this->getUserByLogin()->getSettings()->get('nextLoginPossibleTime') - time()
            : 0;
    }

    /**
     * Check if current user (who tried to log in by this client auth form) is delayed for login action
     *
     * @return bool
     * @since 1.8
     */
    public function isDelayedLoginAction()
    {
        return $this->getDelayedLoginTime() > 0;
    }

    /**
     * Get a failed login attempts count
     *
     * @return int
     * @since 1.8
     */
    public function getFailedLoginAttemptsCount()
    {
        return (int)$this->getUserByLogin()->getSettings()->get('failedLoginAttemptsCount', 0);
    }

    /**
     * Increase a counter of failed login attempts
     * (Used after failed login action)
     *
     * @since 1.8
     */
    public function countFailedLoginAttempts(): void
    {
        if ($this->getUserByLogin()) {
            $this->getUserByLogin()->getSettings()->set('failedLoginAttemptsCount', $this->getFailedLoginAttemptsCount() + 1);
            $this->delayLoginAfterFailedAttempt();
        }
    }

    /**
     * Reset a counter of failed login attempts
     * (Used after successful login action)
     *
     * @since 1.8
     */
    public function resetFailedLoginAttempts(): void
    {
        if ($this->getUserByLogin()) {
            $this->getUserByLogin()->getSettings()->delete('failedLoginAttemptsCount');
            $this->getUserByLogin()->getSettings()->delete('nextLoginPossibleTime');
        }
    }

    /**
     * Set data(counter and time) to mark the user is delayed for next login action
     *
     * @since 1.8
     */
    public function delayLoginAfterFailedAttempt(): void
    {
        if (!$this->getUserByLogin()) {
            return;
        }

        /** @var Module $module */
        $module = Yii::$app->getModule('user');

        $delaySeconds = 0;
        foreach ($module->failedLoginDelayTimes as $configAttempts => $configSeconds) {
            if ($this->getFailedLoginAttemptsCount() > $configAttempts) {
                $delaySeconds = $configSeconds;
            }
        }

        $this->getUserByLogin()->getSettings()->set('nextLoginPossibleTime', time() + $delaySeconds);
    }

    /**
     * Report that the logged in user had some failed attempts
     * (Used to display the report right after successful login action)
     *
     * @since 1.8
     */
    public function reportAboutFailedLoginAttempts(): void
    {
        if (!$this->getUserByLogin()) {
            return;
        }

        if ($this->getFailedLoginAttemptsCount() > 0) {
            Yii::$app->getView()->warn(Yii::t('UserModule.base', 'Unsuccessful login attempts since last login: {failedLoginAttemptsCount}', [
                '{failedLoginAttemptsCount}' => $this->getFailedLoginAttemptsCount(),
            ]));
        }
    }

    /**
     * Action after successful login action
     */
    public function onSuccessLogin(): void
    {
        $this->reportAboutFailedLoginAttempts();
        $this->resetFailedLoginAttempts();
        // Reset cached User because we don't need this anymore,
        // but we should reset in order to avoid issues on tests where it may be used by different users after `$I->logout();`
        $this->loginUser = null;
    }

}
