<?php

namespace humhub\widgets\filter;

use humhub\helpers\Html;

class TextFilterInput extends FilterInput
{
    /**
     * @inheritdoc
     */
    public $view = 'textInput';

    /**
     * @inheritdoc
     */
    public $type = 'text';

    /**
     * @var string data-action-click handler of the input event
     */
    public $changeAction = 'inputChange';

    /**
     * @inheritdoc
     */
    public function prepareOptions(): void
    {
        parent::prepareOptions();

        $this->options['data-action-keydown'] = $this->changeAction;
        Html::addCssClass($this->options, 'form-control');
    }
}
