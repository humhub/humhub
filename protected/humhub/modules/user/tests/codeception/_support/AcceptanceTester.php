<?php

namespace user;

use Codeception\Lib\Friend;
use humhub\modules\user\models\fieldtype\BaseType;
use humhub\modules\user\models\User;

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
 * @method Friend haveFriend($name, $actorClass = null)
 *
 * @SuppressWarnings(PHPMD)
 */
class AcceptanceTester extends \AcceptanceTester
{
    use _generated\AcceptanceTesterActions;

    /**
     * Define custom actions here
     */

    public function impersonateUser($userName)
    {
        $this->clickAccountDropDown();
        $this->click('Administration');
        $this->expectTo('see the users list');

        $user = User::findOne(['username' => $userName]);
        $this->runTableRowAction($user->displayName, 'Impersonate', true);
    }

    public function stopImpersonation()
    {
        $this->clickAccountDropDown();
        $this->click('Stop impersonation');
    }

    /**
     * @param string $type the class of the field type; the form's select sends its id ({@see BaseType::getFieldTypeId()})
     */
    public function createProfileField(string $title, string $type, $options = [])
    {
        $options = array_merge([
            'categoryTitle' => 'Test fields',
            'internalName' => preg_replace('/[^a-z0-9]+/i', '_', strtolower($title)),
            'required' => false,
            'visible' => false,
            'showAtRegistration' => false,
            'editable' => false,
            'searchable' => false,
            'checkboxlist-options' => '',
        ], $options);

        $this->waitForText('Profiles', 10, '.content-card .card-title');
        $this->waitForText($options['categoryTitle']);
        $this->click($options['categoryTitle']);
        $this->waitForText('Add new field', 10, '.tab-pane.active');
        $this->click('Add new field', '.tab-pane.active');
        $this->waitForText('Create new profile field');
        $this->fillField('#profilefield-internal_name', $options['internalName']);
        $this->fillField('#profilefield-title', $title);
        $this->selectOption('#profilefield-fieldtypeid', ['value' => (string)(new BaseType())->getFieldTypeId($type)]);

        $this->scrollToBottom();
        $this->wait(1);

        if ($options['required']) {
            $this->checkOption('#profilefield-required');
        }

        if ($options['visible']) {
            $this->checkOption('#profilefield-visible');
        }

        if ($options['showAtRegistration']) {
            $this->checkOption('#profilefield-show_at_registration');
        }

        if ($options['editable']) {
            $this->checkOption('#profilefield-editable');
        }

        if ($options['searchable']) {
            $this->checkOption('#profilefield-searchable');
        }

        if ($options['checkboxlist-options']) {
            $this->fillField('#checkboxlist-options', $options['checkboxlist-options']);
        }

        $this->scrollToBottom();
        $this->wait(1);
        $this->click('Save');
        $this->seeSuccess();
    }
}
