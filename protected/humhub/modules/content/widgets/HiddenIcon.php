<?php

namespace humhub\modules\content\widgets;

use humhub\modules\content\components\ContentActiveRecord;
use humhub\widgets\Icon;
use Throwable;
use Yii;

/**
 * Usage:
 *
 * ```php
 * <?= HiddenIcon::getByModel($model) ?>
 * ```
 *
 * @since 1.14
 */
class HiddenIcon extends Icon
{
    /**
     * @var ContentActiveRecord|null the record whose icon the widget renders, empty if it is not hidden
     * (`HiddenIcon::widget(['model' => $record])`, as in {@see WallEntryIcons})
     * @since 1.20
     */
    public ?ContentActiveRecord $model = null;

    /**
     * Returns a visibility icon with tooltip for the given $model.
     *
     * @param ContentActiveRecord $model
     * @return Icon|string
     * @throws Throwable
     */
    public static function getByModel(ContentActiveRecord $model)
    {
        if ($model->content->hidden) {
            return static::get('eye-slash')->tooltip(Yii::t('ContentModule.base', 'Hidden'))->focusable();
        }

        return '';
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        return $this->model === null ? parent::run() : (string) static::getByModel($this->model);
    }
}
