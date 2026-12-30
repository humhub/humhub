<?php

namespace humhub\modules\content\widgets;

use humhub\modules\content\components\ContentActiveRecord;
use yii\base\Widget;

class WallEntryBadges extends Widget
{
    /**
     * Content Object with SIContentBehaviour
     * @var ContentActiveRecord
     */
    public $object;

    /**
     * Executes the widget.
     */
    public function run()
    {
        return $this->render('badges', [
            'object' => $this->object,
        ]);
    }

}
