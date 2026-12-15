<?php

namespace humhub\modules\content\widgets;

use DateTime;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\widgets\Icon;
use Yii;
use yii\base\InvalidConfigException;

/**
 * Can be used to render an update icon for a given date.
 *
 * Usage:
 *
 * ```php
 * <?= UpdatedIcon::updateIcon($model->updated_at) ?>
 * ```
 * @package humhub\modules\content\widgets
 * @since 1.7
 */
class UpdatedIcon extends Icon
{
    /**
     * The icon name used for rendering
     */
    public const ICON_NAME = 'clock-o';

    /**
     * @var ContentActiveRecord|null the record whose icon the widget renders, empty if it was never updated
     * (`UpdatedIcon::widget(['model' => $record])`, as in {@see WallEntryIcons})
     * @since 1.20
     */
    public ?ContentActiveRecord $model = null;

    /**
     * Creates an updated icon with tooltip containing a formatted date
     *
     * @param $updateDate int|string|DateTime $value the value to be formatted
     * @return Icon
     * @throws InvalidConfigException
     */
    public static function getByDated($updateDate)
    {
        return static::get(static::ICON_NAME)
            ->tooltip(Yii::t('ContentModule.base', 'Last updated {time}', ['time' => Yii::$app->formatter->asDate($updateDate, 'medium') . ' - ' . Yii::$app->formatter->asTime($updateDate, 'short')]))
            ->focusable();
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        if (!$this->model instanceof ContentActiveRecord) {
            return parent::run();
        }

        return $this->model->content->isUpdated() ? (string) static::getByDated($this->model->content->updated_at) : '';
    }

}
