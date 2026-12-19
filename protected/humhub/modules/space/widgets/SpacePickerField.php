<?php

namespace humhub\modules\space\widgets;

use humhub\modules\content\widgets\ContentContainerPickerField;
use humhub\modules\space\models\Space;
use Yii;
use yii\db\ActiveQuery;

/**
 * Mutliselect input field for selecting space guids.
 *
 * @package humhub.modules_core.space.widgets
 * @since 1.2
 * @author buddha
 */
class SpacePickerField extends ContentContainerPickerField
{
    public $itemClass = Space::class;
    /**
     * @inheritdoc
     */
    public $defaultRoute = '/space/browse/search-json';

    /**
     * @inheritdoc
     * Min guids string value
     */
    public $minInput = 2;

    /**
     * @inheritdoc
     */
    protected function getData()
    {
        $result = parent::getData();
        $allowMultiple = $this->maxSelection !== 1;
        $result['placeholder'] = Yii::t('SpaceModule.chooser', 'Select {n,plural,=1{Space} other{Spaces}}', ['n' => ($allowMultiple) ? 2 : 1]);
        $result['placeholder-more'] = Yii::t('SpaceModule.chooser', 'Add Space');
        $result['no-result'] = Yii::t('SpaceModule.chooser', 'No Spaces found for the given query');

        if ($this->maxSelection) {
            $result['maximum-selected'] = Yii::t('SpaceModule.chooser', 'This field only allows a maximum of {n,plural,=1{# Space} other{# Spaces}}', ['n' => $this->maxSelection]);
        }

        return $result;
    }

    /**
     * @inheritdoc
     *
     * The given GUIDs may come from a request or stored settings, so only spaces visible for the current user are loaded.
     */
    public function loadItems($selection = null)
    {
        if (empty($selection) || $selection instanceof ActiveQuery) {
            return parent::loadItems($selection);
        }

        // For older version (prior 1.2) - try to convert comma separated list to array
        if (!is_array($selection)) {
            $selection = explode(',', $selection);
        }

        return Space::find()->visible()->andWhere(['space.' . $this->itemKey => $selection])->all();
    }

    /**
     * @inheritdoc
     * @since 1.20
     */
    public function getSource(): ?array
    {
        return $this->hasOwnSearch(self::class) ? null : ['source' => 'space', 'params' => ['scope' => 'all']];
    }
}
