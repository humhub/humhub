<?php

namespace humhub\widgets;

use yii\helpers\ArrayHelper;

class Pjax extends \yii\widgets\Pjax
{
    public $timeout = 30000;

    public function init(): void
    {
        $class = (array) ArrayHelper::getValue($this->options, 'class', []);
        $class[] = 'exclude-from-pjax-client';
        $this->options['class'] = $class;

        parent::init();
    }
}
