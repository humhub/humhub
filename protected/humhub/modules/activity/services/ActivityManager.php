<?php

namespace humhub\modules\activity\services;

use humhub\components\db\AfterCommit;
use humhub\components\Event;
use humhub\helpers\DataTypeHelper;
use humhub\models\RecordMap;
use humhub\modules\activity\components\BaseActivity;
use humhub\modules\activity\events\BeforeDispatchEvent;
use humhub\modules\activity\live\NewActivity;
use humhub\modules\activity\models\Activity;
use humhub\modules\content\components\ContentAddonActiveRecord;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\interfaces\ContentProvider;
use humhub\modules\content\models\Content;
use humhub\modules\user\models\User;
use Throwable;
use Yii;
use yii\base\Component;
use yii\base\InvalidArgumentException;
use yii\base\InvalidValueException;

/**
 * Writes, loads and maintains activities, see `docs/develop/concept-activities.md`.
 *
 * @api
 */
class ActivityManager extends Component
{
    /**
     * @event BeforeDispatchEvent before an activity is written; set `isValid` to `false` to skip it
     * @api
     */
    public const EVENT_BEFORE_DISPATCH = 'beforeDispatch';

    /**
     * Writes an activity of `$class` about `$target` (a content, a content addon or a container) caused by
     * `$user` (the logged-in user by default); `null` when a handler of {@see EVENT_BEFORE_DISPATCH} skipped it.
     *
     * @param class-string<BaseActivity> $class
     * @api
     * @deprecated since 1.20, use `MyActivity::send($target, $user)` ({@see BaseActivity::send()})
     */
    public static function dispatch(
        string $class,
        ContentProvider|ContentContainerActiveRecord $target,
        ?User $user = null,
    ): ?BaseActivity {
        if (!DataTypeHelper::isClassType($class, BaseActivity::class)) {
            throw new InvalidArgumentException("Class {$class} does not implement " . BaseActivity::class);
        }

        $event = new BeforeDispatchEvent([
            'class' => $class,
            'target' => $target,
            'user' => $user,
            // as up to 1.19
            'data' => ['class' => $class, 'target' => $target, 'user' => $user],
        ]);
        Event::trigger(static::class, self::EVENT_BEFORE_DISPATCH, $event);

        if (!$event->isValid) {
            return null;
        }

        $model = new Activity();
        $model->class = $class;
        if ($target instanceof ContentProvider) {
            $model->contentcontainer_id = $target->content->contentcontainer_id;
            $model->content_id = $target->content->id;
        } else {
            $model->contentcontainer_id = $target->contentcontainer_id;
        }

        if ($target instanceof ContentAddonActiveRecord) {
            $model->content_addon_record_id = RecordMap::getId($target);
        }

        if (!$user instanceof User && Yii::$app->user->isGuest) {
            throw new InvalidArgumentException('Could not automatically determine if the user is guest.');
        }

        $model->created_by = $user instanceof User ? $user->id : Yii::$app->user->identity->id;
        $model->save();

        try {
            $activity = static::load($model);
        } catch (InvalidValueException $e) {
            // The target was deleted while the activity was written, e.g. a comment deleted by a
            // concurrent request: such an activity can never be rendered, so don't keep it
            Yii::warning('Discarded Activity #' . $model->id . ' without target: ' . $e->getMessage(), 'activity');
            $model->delete();
            return null;
        }

        (new GroupingService($activity))->afterInsert();

        static::sendLiveEvent($model);

        return $activity;
    }

    /**
     * Tells the containers's audience that there is a new activity, so a listening
     * {@see \humhub\modules\activity\live\NewActivity} consumer (the ActivityBox island) can
     * refresh. Sent AFTER the grouping ran, because until then it is not decided whether this
     * activity starts an entry or joins one, and after the commit, so the refresh finds it.
     *
     * Only for activities that belong to a container: the live system routes by container and
     * visibility, and an activity without one has no audience to route to. Its visibility is
     * the content's own where there is content, and private otherwise — a container-level
     * activity ("joined the space") is for that container's members, never wider.
     */
    private static function sendLiveEvent(Activity $record): void
    {
        if ($record->contentcontainer_id === null) {
            return;
        }

        $event = new NewActivity([
            'activityId' => (int)$record->id,
            'contentContainerId' => (int)$record->contentcontainer_id,
            'containerGuid' => $record->contentContainer?->guid,
            'visibility' => $record->content->visibility ?? Content::VISIBILITY_PRIVATE,
        ]);
        AfterCommit::run(static fn() => Yii::$app->live->send($event));
    }

    /**
     * The activity of a record (for a group, of its newest member).
     *
     * @internal
     */
    public static function load(Activity $record): BaseActivity
    {
        if (!empty($record->group_max_id) && $record->group_max_id !== $record->id) {
            $groupCount = $record->group_count;
            $record = Activity::findOne(['activity.id' => $record->group_max_id]);
            $record->group_count = $groupCount;
        }

        return Yii::createObject($record->class, ['record' => $record]);
    }

    /**
     * Should be triggered on all possible Activity related Content changes.
     * e.g. Visibility, Move Content
     *
     * @internal
     */
    public static function afterContentChange(Content $content): void
    {
        Activity::updateAll(['contentcontainer_id' => $content->contentcontainer_id], ['content_id' => $content->id]);
        foreach (Activity::find()->andWhere(['content_id' => $content->id])->all() as $activity) {
            // An activity whose target is gone must not block the change of the content
            try {
                (new GroupingService(static::load($activity)))->afterUpdate();
            } catch (Throwable $e) {
                Yii::warning('Could not load Activity #' . $activity->id . ' for grouping after content change: ' . $e->getMessage(), 'activity');
            }
        }
    }
}
