<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\queue;

use Exception;
use Yii;
use yii\base\BaseObject;
use yii\base\Event;
use yii\queue\ExecEvent;
use yii\queue\PushEvent;
use humhub\modules\queue\interfaces\ExclusiveJobInterface;
use humhub\modules\queue\helpers\QueueHelper;
use yii\queue\RetryableJobInterface;

/**
 * Events provides callbacks to handle events.
 *
 * @since 1.3
 * @author luke
 */
class Events extends BaseObject
{
    /**
     * Cron call back
     */
    public static function onCronRun(Event $event): void
    {
        // Yii::$app->queue->push(new CleanupExclusiveJobs());
    }

    /**
     * Callback for errors while queue execution
     */
    public static function onQueueError(ExecEvent $event): void
    {
        /** @var Exception $exception */
        $exception = $event->error;
        Yii::error(
            'Could not execute queued job! Message: ' . $exception->getMessage(
            ) . ' Trace:' . $exception->getTraceAsString(),
            'queue',
        );
    }

    /**
     * Callback before new jobs in the queue.
     * Handles exclusive jobs.
     */
    public static function onQueueBeforePush(PushEvent $event): void
    {
        if ($event->job instanceof ExclusiveJobInterface) {
            // Do not add exclusive jobs if already exists in queue
            if (QueueHelper::isQueued($event->job)) {
                $event->handled = true;
            }
        }

        if ($event->job instanceof LongRunningActiveJob) {
            $event->ttr = Yii::$app->getModule('queue')->longRunningJobTtr;
        }
    }

    /**
     * Callback after new jobs in the queue.
     * Handles exclusive jobs.
     */
    public static function onQueueAfterPush(PushEvent $event): void
    {
        if ($event->job instanceof ExclusiveJobInterface) {
            QueueHelper::markAsQueued($event->id, $event->job);
        }
    }

    /**
     * Skips a job that is still in the queue after an attempt, e.g. because its worker was killed: a job runs again
     * only if it is retryable and its `canRetry()` allows another attempt. Otherwise a job that brings down its worker
     * would run again after every TTR.
     */
    public static function onQueueBeforeExec(ExecEvent $event): void
    {
        if ($event->attempt <= 1) {
            return;
        }

        // The error of the previous attempt is not stored: the event only has the one of reading the job, usually none
        if ($event->job instanceof RetryableJobInterface && $event->job->canRetry($event->attempt - 1, $event->error)) {
            return;
        }

        Yii::error(
            'Job ' . ($event->job !== null ? $event->job::class : self::class) . ' (' . $event->id . ') has failed (Timeout? Max. Execution Time too low?) and is still in queue. Skipping.',
            'queue',
        );
        $event->handled = true;
    }

}
