<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets\form;

use humhub\helpers\Html;
use humhub\modules\ui\form\widgets\JsInputWidget;
use humhub\modules\ui\icon\widgets\Icon;
use yii\base\Widget;
use yii\helpers\ArrayHelper;

/**
 * A HumHub enhanced version of native bootstrap ActiveField
 *
 * @since 1.2
 * @author Luke
 */
class ActiveField extends \yii\bootstrap5\ActiveField
{
    /**
     * @inheritdoc
     * @var ActiveForm
     */
    public $form;

    /**
     * @var bool Can be set to true in order to prevent this field from being rendered. This may be used by InputWidgets
     * or other fields responsible for custom visibility management.
     *
     * @since 1.6
     */
    public $preventRendering = false;

    public function isPreventRendering(): bool
    {
        return $this->preventRendering
            || (
                $this->form->renderOnlySafeAttributes
                && !$this->model->isAttributeSafe($this->attribute)
                && empty($this->inputOptions['readonly'])
            );
    }

    /**
     * @inheritdoc
     */
    public function widget($class, $config = [])
    {
        /* @var $class Widget */
        $config['model'] = $this->model;
        $config['attribute'] = $this->attribute;
        $config['view'] = $this->form->getView();

        if (is_subclass_of($class, JsInputWidget::class)) {
            if (isset($config['options'])) {
                $this->adjustLabelFor($config['options']);
            }

            $config['field'] = $this;
        }

        $this->setReadOnlyFromOptions($config);

        return parent::widget($class, $config);
    }

    /**
     * @inheritdoc
     */
    public function begin()
    {
        return $this->isPreventRendering() ? '' : parent::begin();
    }

    /**
     * @inheritdoc
     */
    public function render($content = null): string
    {
        return $this->isPreventRendering() ? '' : parent::render($content);
    }

    /**
     * @inheritdoc
     */
    public function end()
    {
        return $this->isPreventRendering() ? '' : parent::end();
    }

    /**
     * Override drop-down list to enable plugin Select2 with
     *     searchable feature if items >= $options['minimumResultsForSearch'],
     *     -1 - to never display the search box,
     *      0 - always display the search box.
     * @inheritdoc
     */
    public function dropDownList($items, $options = []): self
    {
        return parent::dropDownList($items, Html::getDropDownListOptions($options));
    }

    /**
     * Use option 'template' = 'pills' to stylize radio inputs to pills
     * Other options for the template:
     *  - 'wide' = true to make it wide to full width
     *  - 'activeIcon' - Icon for an active radio item (only if the item has no icon)
     *
     * @inheritdoc
     */
    public function radioList($items, $options = []): self
    {
        if (isset($options['template']) && $options['template'] === 'pills') {
            unset($options['template']);
            $this->label(false);
            Html::addCssClass($options, 'radio-pills');
            if (isset($options['wide'])) {
                if ($options['wide']) {
                    Html::addCssClass($options, 'radio-pills-wide');
                }
                unset($options['wide']);
            }

            $itemOptions = $options['itemOptions'] ?? [];
            $encode = ArrayHelper::getValue($options, 'encode', true);
            if (isset($options['activeIcon'])) {
                $activeIcon = $options['activeIcon'];
                unset($options['activeIcon']);
            } else {
                $activeIcon = 'check-circle';
            }

            $options['item'] = function ($index, $label, $name, $checked, $value) use ($itemOptions, $encode, $activeIcon) {
                if (!$checked && empty($value) && empty($this->model->{$this->attribute})) {
                    $checked = true;
                }

                $icon = null;
                if (is_array($label)) {
                    $icon = $label['icon'] ?? $label[0] ?? null;
                    $label = $label['label'] ?? $label[1] ?? '';
                }
                if (empty($icon)) {
                    $icon = Icon::get($activeIcon)->class('radio-pill-active-icon');
                }

                $options = array_merge([
                    'label' => ($icon ? Icon::get($icon) : '') . ($encode ? Html::encode($label) : $label),
                    'value' => $value,
                ], $itemOptions);
                return '<div class="radio' . ($checked ? ' active' : '') . '">'
                    . Html::radio($name, $checked, $options)
                    . '</div>';
            };
        }

        return parent::radioList($items, $this->labelGroup($options));
    }

    /**
     * The container is a `role="group"` named by the label of the field, without `aria-required`
     * @inheritdoc
     */
    public function checkboxList($items, $options = []): self
    {
        $options['role'] ??= 'group';
        $options['aria-required'] ??= false; // not allowed on role="group"

        return parent::checkboxList($items, $this->labelGroup($options));
    }

    /**
     * A `<label>` cannot point to the container of a list, so the container points to the label (WCAG 1.3.1, ARIA17)
     */
    private function labelGroup(array $options): array
    {
        // A label disabled or rendered before the list has no id to point to
        if (!isset($options['aria-label']) && $this->enableLabel && !isset($this->parts['{label}'])) {
            $this->labelOptions['id'] ??= ($options['id'] ?? $this->getInputId()) . '-label';
            $options['aria-labelledby'] ??= $this->labelOptions['id'];
        }

        return $options;
    }

    /**
     * @inheritdoc
     */
    protected function addAriaAttributes(&$options)
    {
        $this->setReadOnlyFromOptions($options);
        parent::addAriaAttributes($options);
    }

    /**
     * Set this active field as read only when this flag is set after the field has been already initialized.
     * Directly calling, e.g., `textInput($inputOptions)` does not merge the options into `ActiveField::$inputOptions`.
     * Since the `readonly` option is needed later for `$preventRendering`, the option is intercepted here.
     *
     * @param array $options
     * @return void
     */
    private function setReadOnlyFromOptions(array $options): void
    {
        if (isset($options['readonly']) || isset($options['disabled'])) {
            $this->inputOptions['readonly'] = $options['readonly'] ?? $options['disabled'];
        }
    }
}
