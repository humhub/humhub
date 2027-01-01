<?php

namespace humhub\modules\activity\widgets;

use humhub\components\Widget;
use humhub\helpers\Html;
use humhub\modules\activity\controllers\ActivityBoxController;
use humhub\modules\activity\models\Activity;
use humhub\modules\activity\services\RenderService;
use humhub\modules\content\components\ContentContainerActiveRecord;
use Throwable;
use Yii;
use yii\helpers\Url;

class ActivityBox extends Widget
{
    public ?ContentContainerActiveRecord $contentContainer = null;
    public int $initLimit = 5;

    public function run()
    {
        $activities = ActivityBoxController::getQuery($this->contentContainer?->contentContainerRecord)
            ->limit($this->initLimit)->all();

        return $this->render('activity-box', [
            'activities' => $activities,
            'hasMore' => count($activities) === $this->initLimit,
            'options' => $this->getOptions(),
        ]);
    }

    public static function renderActivity(Activity $activity): string
    {
        try {
            $entry = (new RenderService($activity))->getWeb();
        } catch (Throwable $e) {
            // An activity whose target is gone (e.g. deleted by a concurrent request while the
            // activity was written) must not break the whole box, see also Activity::beforeDelete()
            Yii::warning('Could not render Activity #' . $activity->id . ': ' . $e->getMessage(), 'activity');
            return '';
        }

        return Html::tag('div', $entry, [
            'class' => 'activity-entry',
            'data-activity-id' => $activity->id,
            'data-activity-grouping-key' => $activity->grouping_key,
        ]);
    }

    protected function getOptions(): array
    {
        return [
            'id' => 'activity-box-content',
            'class' => 'hh-list activities',
            'data' => $this->getData(),
        ];
    }

    protected function getData(): array
    {
        return [
            'ui-widget' => 'activity.ActivityBox',
            'ui-init' => true,
            'box-url' => Url::to(['/activity/activity-box/load', 'contentContainer' => $this->contentContainer]),
        ];
    }
}
