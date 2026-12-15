<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets\form;

use humhub\helpers\Html;
use humhub\modules\user\components\SudoMode;
use Yii;
use yii\base\Widget;
use yii\helpers\Url;

/**
 * A HumHub enhanced version of native bootstrap ActiveForm
 *
 * @since 1.2
 * @author Luke
 */
class ActiveForm extends \yii\bootstrap5\ActiveForm
{
    /**
     * @inheritdoc
     */
    public $enableClientValidation = false;

    /**
     * @var bool True to render only fields which are active by current scenario and it is not readonly
     * @since 1.18
     */
    public $renderOnlySafeAttributes = false;

    /**
     * @inheritdoc
     */
    public $fieldClass = ActiveField::class;

    /**
     * @var bool If user trying to leave unsaved data on the page
     * this option implements the message box that asks user to save
     * data of the form before leaving.
     */
    public $acknowledge = false;

    /**
     * @var bool whether the form's action is protected by the sudo mode: while the user's sudo mode is not active,
     * `humhub.ui.sudo` asks for the confirmation before the form is sent (docs/develop/concept-sudo-mode.md). Inputs
     * with the attribute `data-sudo-field` narrow it: the form asks only when one of them was changed.
     * @since 1.20
     */
    public bool $sudo = false;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();

        if ($this->acknowledge) {
            $this->options['data-ui-addition'] = 'acknowledgeForm';
        }

        if ($this->sudo && SudoMode::forCurrentUser()?->isActive() === false) {
            $this->options['data-sudo-required'] = Url::to(['/user/sudo/confirm']);
        }
    }

    /**
     * Starts a section of collapsible form fields.
     * Make sure that the `endCollapsibleFields` method is also called afterwards.
     * It is not possible to nest these sections.
     *
     * @param string $title the title of the form field group
     * @param bool $isClosed whether the field group is closed by default
     * @return string
     * @since 1.8
     */
    public function beginCollapsibleFields($title, $isClosed = true)
    {
        $id = 'collapsibleFields-' . (new Widget())->id;

        // A Bootstrap accordion with one item; consecutive groups look like one accordion
        return
            Html::beginTag('div', [
                'class' => 'accordion form-collapsible-fields',
                'data-ui-widget' => 'ui.form.elements.FormFieldsCollapsible',
                'data-ui-init' => 1,
            ])
            . Html::beginTag('div', ['class' => 'accordion-item'])
            // The header keeps the former `.form-collapsible-fields-label` with a `<label>` inside,
            // which module tests click; keyboard handling is in `FormFieldsCollapsible`
            . Html::tag(
                'h3',
                Html::tag('div', Html::label($title, null, ['id' => $id . '-label']) . self::renderUnsavedDot(), [
                    'class' => 'accordion-button form-collapsible-fields-label' . ($isClosed ? ' collapsed' : ''),
                    'data-bs-toggle' => 'collapse',
                    'data-bs-target' => '#' . $id,
                    'tabindex' => '0',
                    'role' => 'button',
                    'aria-expanded' => $isClosed ? 'false' : 'true',
                    'aria-controls' => $id,
                ]),
                ['class' => 'accordion-header'],
            )
            // Named by the title only, without the unsaved dot
            . Html::beginTag('fieldset', [
                'id' => $id,
                'class' => 'accordion-collapse collapse' . ($isClosed ? '' : ' show'),
                'aria-labelledby' => $id . '-label',
            ])
            . Html::beginTag('div', ['class' => 'accordion-body']);
    }

    /**
     * The dot of a group with unsaved changes, shown by `FormFieldsCollapsible`
     */
    private static function renderUnsavedDot(): string
    {
        $label = Yii::t('base', 'Unsaved changes');

        return Html::tag('span', Html::tag('span', $label, ['class' => 'visually-hidden']), [
            'class' => 'accordion-dot badge-dot badge-dot-unsaved d-none',
            'data-bs-toggle' => 'tooltip',
            'data-bs-title' => $label,
        ]);
    }

    /**
     * Starts a section of collapsible form fields.
     *
     * @return string
     * @since 1.8
     */
    public function endCollapsibleFields()
    {
        return Html::endTag('div')
            . Html::endTag('fieldset')
            . Html::endTag('div')
            . Html::endTag('div');
    }
}
