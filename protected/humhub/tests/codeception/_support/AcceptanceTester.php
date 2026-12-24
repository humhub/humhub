<?php

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverKeys;
use tests\codeception\_pages\LoginPage;
use yii\helpers\Url;

/**
 * Inherited Methods
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method \Codeception\Lib\Friend haveFriend($name, $actorClass = NULL)
 *
 * @SuppressWarnings(PHPMD)
 */
class AcceptanceTester extends BaseTester
{
    use _generated\AcceptanceTesterActions;

    public $guestAccessAllowed = false;

    public function amAdmin($logout = false)
    {
        $this->amUser('Admin', 'admin&humhub@PASS%worD!', $logout);
    }

    public function amSpaceAdmin($logout = false, $spaceId = 2)
    {
        switch ($spaceId) {
            case 1:
            case 3:
                $this->amAdmin($logout);
                break;
            case 2:
            case 4:
                $this->amUser1($logout);
                break;
        }

        $this->amOnSpace($spaceId);
    }

    public function amUser1($logout = false)
    {
        $this->amUser('User1', 'user^humhub@PASS%worD!', $logout);
    }

    public function amUser2($logout = false)
    {
        $this->amUser('User2', 'user^humhub@PASS%worD!', $logout);
    }

    public function amUser3($logout = false)
    {
        $this->amUser('User3', 'user^humhub@PASS%worD!', $logout);
    }

    public function amOnSpace1($path = '/space/space', $params = [])
    {
        $this->amOnSpace(1, $path, $params);
    }

    public function amOnSpace2($path = '/space/space', $params = [])
    {
        $this->amOnSpace(2, $path, $params);
    }

    public function amOnSpace3($path = '/space/space', $params = [])
    {
        $this->amOnSpace(3, $path, $params);
    }

    public function amOnSpace4($path = '/space/space', $params = [])
    {
        $this->amOnSpace(4, $path, $params);
    }

    public function amOnSpace($guid, $path = '/space/space', $params = [])
    {
        if (!$path) {
            $path = '/space/space';
        }

        if (is_int($guid)) {
            $guid = $this->getFixtureSpaceGuid(--$guid);
        }

        $params['sguid'] = $guid;
        $params[0] = $path;

        $this->amOnRoute($params);
    }

    public function dontSeeInDropDown($selector, $text)
    {
        $this->click($selector);
        $this->wait(1);
        $this->dontSee($text, $selector);
        $this->click($selector);
    }

    public function seeInDropDown($selector, $text)
    {
        $this->click($selector);
        $this->wait(1);
        $this->see($text, $selector);
        $this->click($selector);
    }

    public function allowGuestAccess()
    {
        $this->amOnRoute(['/admin/authentication']);
        $this->jsClick('#authenticationsettingsform-allowguestaccess');
        $this->scrollToBottom();
        $this->wait(1);
        $this->click('button.btn-primary', '#authentication-settings-form');
        $this->wait(1);
        $this->guestAccessAllowed = true;
    }

    public function amOnRoute($route)
    {
        $this->amOnPage(Url::to($route));
    }

    /**
     * Runs an action of a data table's row (its ⋮ menu): the row is found by a text it shows,
     * `$confirm` answers the confirmation the action asks for.
     */
    public function runTableRowAction(string $rowText, string $action, bool $confirm = false): void
    {
        $row = "//tr[@data-id][contains(., '" . $rowText . "')]";
        $this->waitForElementVisible($row, 10);
        $this->click($row . "//*[contains(@class, 'data-table-actions-toggle')]");
        $this->waitForText($action, 5, '.dropdown-menu.show');
        $this->click($action, '.dropdown-menu.show');

        if ($confirm) {
            $this->waitForElementVisible('#globalModalConfirm', 5);
            $this->click($action, '#globalModalConfirm');
        }
    }

    /**
     * Waits until a data table's row showing the text is gone (e.g. after removing it).
     */
    public function waitForTableRowRemoved(string $rowText): void
    {
        $this->waitForElementNotVisible("//tr[@data-id][contains(., '" . $rowText . "')]", 10);
    }

    public function createTopics($guid, $topics = [])
    {
        $this->amOnSpace($guid, '/topic/manage');
        $this->waitForText('Topics', 10, '#layout-content-column .content-card .card-title');

        if (is_string($topics)) {
            $topics = [$topics];
        }

        foreach ($topics as $topic) {
            $this->fillField('#topic-name', $topic);
            $this->click('.input-group .btn-light');
            $this->waitForText($topic, 10, '.layout-content-container .table-hover');
        }
    }

    public function createPost($text, $topics = null)
    {
        $this->jsClick('#contentForm_message');
        $this->wait(1);
        $this->fillField('#contentForm_message .humhub-ui-richtext', $text);
        $this->executeJS("$('#contentForm_message').trigger('focusout');");
        $this->wait(1);

        if ($topics) {
            $this->click('.dropdown-toggle', '.contentForm_options .nav-pills');
            $this->wait(1);
            $this->click('Topics', '.contentForm_options');
            $this->waitForElementVisible('#postTopicContainer');
            $this->selectFromPicker('#postTopicInput', $topics);
        }

        $this->jsClick('#post_submit_button');
        $this->waitForText($text, 30, '.wall-entry');
    }

    public function amOnDashboard()
    {
        tests\codeception\_pages\DashboardPage::openBy($this);
    }

    public function seeSuccess($text = null)
    {
        $this->waitForElementVisible('#status-bar .toast-success', 30);
        $this->waitForElementVisible('#status-bar .toast-close');

        if ($text) {
            $this->see($text, '#status-bar');
        }

        $this->jsClick('.toast-close');
        $this->waitForElementNotVisible('#status-bar .toast');
    }

    public function seeWarning($text = null)
    {
        $this->waitForElementVisible('#status-bar .toast-warning', 20);
        $this->waitForElementVisible('#status-bar .toast-close');

        if ($text) {
            $this->see($text, '#status-bar');
        }

        $this->waitForElementVisible('#status-bar .toast-close');
        $this->wait(1);
        $this->click('#status-bar .toast-close');
        $this->waitForElementNotVisible('#status-bar .toast');
    }

    public function seeError($text = null)
    {
        $this->waitForElementVisible('#status-bar .toast-danger', 20);
        $this->waitForElementVisible('#status-bar .toast-close');

        if ($text) {
            $this->see($text, '#status-bar');
        }
        $this->waitForElementVisible('#status-bar .toast-close');
        $this->wait(1);
        $this->click('#status-bar .toast-close');
        $this->waitForElementNotVisible('#status-bar .toast');
    }

    public function seeInfo($text = null)
    {
        $this->waitForElementVisible('#status-bar .toast-info', 20);
        $this->waitForElementVisible('#status-bar .toast-close');

        if ($text) {
            $this->see($text, '#status-bar');
        }

        $this->waitForElementVisible('#status-bar .toast-close');
        $this->wait(1);
        $this->click('#status-bar .toast-close');
        $this->waitForElementNotVisible('#status-bar .toast');
    }

    public function amUser($user = null, $password = null, $logout = false)
    {
        if ($logout) {
            $this->logout();
        }

        $user = ($user != null) ? $user : 'User1';
        $password = ($password != null) ? $password : 'user^humhub@PASS%worD!';
        $this->login($user, $password);
        $this->waitForElementVisible('#wallStream', 30);
    }

    public function login($user, $password)
    {
        LoginPage::openBy($this)->login($user, $password);
    }

    public function logout()
    {
        $this->wait(2);
        $this->jsClick('[data-menu-id="account-logout"]');
        if (!$this->guestAccessAllowed) {
            $this->waitForElementVisible('#login-form');
        } else {
            $this->waitForText('Sign in / up');
            $this->wait(1);
        }
    }

    public function enableModule($guid, $moduleId): void
    {
        $this->amOnSpace($guid, '/space/manage/module');
        $this->seeElement('.enable-module-' . $moduleId);
        $this->jsClick('.enable-module-' . $moduleId);
        $this->waitForElement('.disable-module-' . $moduleId);
        $this->amOnSpace($guid);
    }

    public function clickAccountDropDown()
    {
        $this->jsClick('#account-dropdown-link');
        $this->waitForElementVisible('.account > .dropdown-menu.show');
    }

    public function amOnDirectory()
    {
        return tests\codeception\_pages\DirectoryPage::openBy($this);
    }

    public function amOnProfile()
    {
        return tests\codeception\_pages\ProfilePage::openBy($this);
    }

    public function amOnUser1Profile()
    {
        $this->amOnPage('/u/user1/user/profile/home');
    }

    public function amOnUser2Profile()
    {
        $this->amOnPage('/u/user2/user/profile/home');
    }

    public function amOnUser3Profile()
    {
        $this->amOnPage('/u/user3/user/profile/home');
    }

    /**
     * Opens (or closes) the notification dropdown once its island has mounted.
     */
    public function toggleNotifications()
    {
        $this->waitForElementVisible('.notifications .ti-bell', 10);
        $this->click('.notifications .ti-bell');
    }

    public function seeInNotifications($text, $click = false)
    {
        $this->toggleNotifications();
        $this->waitForText('Notifications', 5, '.notifications');
        $this->waitForText($text, 5, '.notifications');

        if ($click) {
            $this->click($text, '.notifications');
            $this->wait(2);
        } else {
            $this->toggleNotifications();
        }

    }

    /**
     * Selects $userName for a given userPicker. Note this implementation will
     * just take the first result found for the given username.
     *
     * @param string $userName
     * @throws Exception
     */
    public function selectUserFromPicker($selector, $userName)
    {
        $this->selectFromPicker($selector, $userName);
    }

    public function selectFromPicker($selector, $search)
    {
        if (is_array($search)) {
            foreach ($search as $searchItem) {
                $this->selectFromPicker($selector, $searchItem);
                $this->wait(1);
            }
        } else {
            $input = $selector . ' + .picker-host .picker-input';
            // The picker is an island: it renders once its scripts are loaded, after the page
            $this->waitForElementVisible($input, 10);
            $this->fillField($input, $search);
            // The answer to the text is in (no spinner), then its first item is active.
            $this->waitForElementNotVisible($selector . ' + .picker-host .select-menu-spinner', 10);
            $this->waitForText($search, 10, $selector . ' + .picker-host .select-menu-option.is-focused');
            $this->pressKey($input, WebDriverKeys::ENTER);
            // A multiple picker keeps its list open after a choice: close it, it may cover the next control.
            // (Only when open: Escape on a closed picker would close a surrounding modal.)
            if ($this->grabAttributeFrom($input, 'aria-expanded') === 'true') {
                $this->pressKey($input, WebDriverKeys::ESCAPE);
            }
        }
    }

    public function dontSeeInNotifications($text)
    {
        $this->toggleNotifications();
        $this->wait(1);
        $this->dontSee($text);
        $this->toggleNotifications();
    }

    public function scrollTop()
    {
        $this->executeJS('window.scrollTo(0,0);');
        $this->wait(1);
    }

    public function jsClick($selector)
    {
        $this->executeJS("$('" . $selector . "')[0].click();");
    }

    public function jsFillField($selector, $value)
    {
        $this->executeJS('$("' . $selector . '").val("' . $value . '");');
    }

    public function jsShow($selector)
    {
        $this->executeJS('$("' . $selector . '").show();');
        $this->wait(1);
    }

    public function jsAttr($selector, $attr, $val)
    {
        $this->executeJS('$("' . $selector . '").attr("' . $attr . '", "' . $val . '");');
    }

    public function scrollToTop()
    {
        $this->executeJS('window.scrollTo(0,0);');
    }

    public function scrollToBottom()
    {
        $this->executeJS('window.scrollTo(0,document.body.scrollHeight);');
    }

    /**
     * Presses keys on whatever has the focus, without focusing anything first (unlike `pressKey()`, which
     * focuses its element). Takes `WebDriverKeys` constants and characters; a modifier (`SHIFT`, `CONTROL`,
     * `ALT`, `META`) is held down for the keys that follow it, e.g. `pressKeyboard(WebDriverKeys::SHIFT, WebDriverKeys::TAB)`.
     */
    public function pressKeyboard(string ...$keys): void
    {
        $modifiers = [WebDriverKeys::SHIFT, WebDriverKeys::CONTROL, WebDriverKeys::ALT, WebDriverKeys::META];
        $this->executeInSelenium(function (RemoteWebDriver $webDriver) use ($keys, $modifiers): void {
            $actions = $webDriver->action();
            $held = [];
            foreach ($keys as $key) {
                if (in_array($key, $modifiers, true)) {
                    $actions->keyDown(null, $key);
                    $held[] = $key;
                } else {
                    $actions->sendKeys(null, $key);
                }
            }
            foreach (array_reverse($held) as $key) {
                $actions->keyUp(null, $key);
            }
            $actions->perform();
        });
    }

    /**
     * A short description of the focused element: tag, id and classes, then its accessible text.
     */
    public function grabActiveElement(): string
    {
        return (string)$this->executeJS('const el = document.activeElement;'
            . ' return el.tagName.toLowerCase() + (el.id ? "#" + el.id : "") + (el.className ? "." + String(el.className).trim().split(/\\s+/).join(".") : "")'
            . ' + " :: " + (el.getAttribute("aria-label") || el.textContent.trim().replace(/\\s+/g, " ").slice(0, 60));');
    }
}
