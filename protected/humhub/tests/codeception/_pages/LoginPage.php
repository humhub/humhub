<?php

namespace tests\codeception\_pages;

use tests\codeception\_support\BasePage;

/**
 * Represents login page
 * @property \AcceptanceTester|\FunctionalTester $actor
 */
class LoginPage extends BasePage
{
    public $route = 'user/auth/login';

    public $registerRoute = 'user/auth/register';

    /**
     * Two-step sign-in: Step 1 (username/email + Continue) followed by Step 2
     * (password). When $password is empty the helper stops on Step 1 so callers
     * can assert against the Step 1 validation error.
     *
     * Assumes the caller has already navigated to Step 1 (via {@see openBy()}
     * or otherwise). Don't insert an `amOnPage()` here — re-loading a page that
     * already carries the form-state binding from `humhub.client.js` triggers
     * its `beforeunload` handler in Selenium and the suite errors out with
     * `UnexpectedAlertOpenException`.
     *
     * @param string $username
     * @param string $password
     */
    public function login($username, $password): void
    {
        if (method_exists($this->actor, 'executeJS')) {
            // `humhub.user.login.js` pre-fills the field with the value remembered in the session
            // storage, which outlives a test. When that happens between clearing the field and
            // typing, a value left by an earlier test is prepended (e.g. "User1User1").
            $this->actor->executeJS("try { sessionStorage.removeItem('humhub.user.login.email'); } catch (e) {}");
        }

        $this->actor->fillField('Login[username]', $username);
        $this->actor->click('#continue-button');

        if ($password === '') {
            // Stay on Step 1; either the username was also empty (validation
            // error visible) or the caller is asserting Step-1 behaviour.
            return;
        }

        // "Please sign in" is the heading on both steps, so we can't wait on it
        // to detect the transition — wait on Step 2's password input instead.
        if (method_exists($this->actor, 'waitForElement')) {
            $this->actor->waitForElement('#login_password');
        }
        $this->actor->fillField('Login[password]', $password);
        $this->actor->click('#login-button');
    }

    public function selfInvite($email): void
    {
        $this->actor->amOnRoute('/' . $this->registerRoute);
        $this->actor->fillField('Invite[email]', $email);
        $this->actor->submitForm('#invite-form', ['Invite' => [
            'email' => $email,
        ]]);
    }

    /**
     * Open the login page and advance to Step 2 (password) for the given user.
     * Useful for tests that need to interact with elements only present on the
     * password screen (e.g. the "Forgot your password?" link).
     */
    public function openPasswordStep($username): void
    {
        // Absolute route — Codeception's amOnRoute treats a leading-slash-less
        // route as relative to the current controller after the first request,
        // which would mangle "user/auth/login" into "user/auth/user/auth/login".
        $this->actor->amOnRoute('/' . $this->route);
        $this->actor->fillField('Login[username]', $username);
        $this->actor->click('#continue-button');
        if (method_exists($this->actor, 'waitForElement')) {
            $this->actor->waitForElement('#login_password');
        }
    }
}
