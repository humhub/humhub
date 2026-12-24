<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace humhub\widgets\filter;

use humhub\components\ActiveRecord;
use humhub\helpers\ArrayHelper;
use humhub\modules\content\components\ContentTagActiveQuery;
use humhub\modules\content\helpers\ContentContainerHelper;
use humhub\modules\space\components\ActiveQuerySpace;
use humhub\modules\user\models\User;
use humhub\widgets\form\BasePicker;
use Yii;

class PickerFilterInput extends FilterInput
{
    /**
     * @inheritdoc
     */
    public $view = 'pickerInput';

    /**
     * @inheritdoc
     */
    public $type = 'picker';

    public $pickerOptions = [];

    public $picker = BasePicker::class;

    /**
     * @var string data-action-change handler of the input event (the `<select>` is no component
     * of its own since 1.20, so the handler is the filter's own `inputChange`)
     */
    public $changeAction = 'inputChange';

    /**
     * @inheritdoc
     */
    protected function initFromRequest()
    {
        $filters = Yii::$app->request->get($this->category);
        if (!is_array($filters) || empty($filters)) {
            return;
        }

        if ($pickerItemClass = $this->getPickerItemClass()) {
            $query = $pickerItemClass::find();
            if ($query instanceof ContentTagActiveQuery) {
                // Only content tags the current user may see, e.g. no topics of private spaces
                $condition = ['IN', 'content_tag.id', $pickerItemClass::find()->select('content_tag.id')->orderBy(null)->readable()];
                $profile = ContentContainerHelper::getCurrent(User::class);
                if ($profile !== null) {
                    // and the tags of the viewed profile, as linked by the topics of its posts
                    $condition = ['OR', $condition, ['content_tag.contentcontainer_id' => $profile->contentcontainer_id]];
                }
                $query->andWhere(['IN', 'content_tag.' . $this->getPicker()->itemKey, $filters])->andWhere($condition);
            } elseif ($query instanceof ActiveQuerySpace) {
                // Only spaces the current user may see
                $query->visible()->andWhere(['IN', 'space.' . $this->getPicker()->itemKey, $filters]);
            } else {
                $query->where(['IN', $this->getPicker()->itemKey, $filters]);
            }
            $this->pickerOptions['selection'] = $query->all();
        } elseif ($pickerItems = $this->getPickerItems()) {
            $this->pickerOptions['selection'] = array_intersect($filters, array_keys($pickerItems));
        }
    }

    protected function getPicker(): BasePicker
    {
        return new $this->picker();
    }

    /**
     * @return ActiveRecord|string|null
     */
    protected function getPickerItemClass()
    {
        $picker = $this->getPicker();
        return $picker->itemClass ?: null;
    }

    /**
     * @return array|null
     */
    protected function getPickerItems()
    {
        $picker = $this->getPicker();
        return (empty($picker->items) || !is_array($picker->items) ? null : $picker->items) ?: ArrayHelper::getValue($this->pickerOptions, 'items', []);
    }

    /**
     * @inheritdoc
     */
    public function prepareOptions(): void
    {
        parent::prepareOptions();

        $this->options['data-action-change'] = $this->changeAction;
        $this->pickerOptions['options'] = $this->options;

    }

    public function getWidgetOptions()
    {

        return ArrayHelper::merge(parent::getWidgetOptions(), ['pickerClass' => $this->picker, 'pickerOptions' => $this->pickerOptions]);
    }
}
