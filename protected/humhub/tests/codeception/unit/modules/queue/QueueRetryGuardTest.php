<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\modules\queue;

use humhub\modules\queue\Events;
use tests\codeception\_support\HumHubDbTestCase;
use yii\base\BaseObject;
use yii\log\Logger;
use yii\queue\ExecEvent;
use yii\queue\JobInterface;
use yii\queue\RetryableJobInterface;

/**
 * A job still in the queue after an attempt, e.g. because its worker was killed, runs again only while its
 * `canRetry()` allows it.
 */
class QueueRetryGuardTest extends HumHubDbTestCase
{
    public function testFirstAttemptRuns(): void
    {
        $job = $this->retryableJob(1);

        $this->assertFalse($this->beforeExec($job, 1)->handled);
        $this->assertSame([], $job->asked);
    }

    public function testRetryableJobRunsAgainWhileItMayRetry(): void
    {
        $job = $this->retryableJob(3);

        $this->assertFalse($this->beforeExec($job, 3)->handled);
        $this->assertSame([[2, null]], $job->asked);
    }

    public function testRetryableJobWithoutAttemptsLeftIsSkipped(): void
    {
        static::logInitialize();
        $job = $this->retryableJob(3);

        $this->assertTrue($this->beforeExec($job, 4)->handled);
        $this->assertSame([[3, null]], $job->asked);
        static::assertLogRegexCount(1, '/^Job .* \(7\) has failed .* Skipping\.$/', Logger::LEVEL_ERROR, ['queue']);
    }

    public function testOtherJobRunsOnlyOnce(): void
    {
        $job = new class extends BaseObject implements JobInterface {
            public function execute($queue): void
            {
            }
        };

        $this->assertFalse($this->beforeExec($job, 1)->handled);
        $this->assertTrue($this->beforeExec($job, 2)->handled);
    }

    private function beforeExec(JobInterface $job, int $attempt): ExecEvent
    {
        $event = new ExecEvent(['id' => '7', 'job' => $job, 'ttr' => 300, 'attempt' => $attempt]);
        Events::onQueueBeforeExec($event);

        return $event;
    }

    /**
     * @return RetryableJobInterface a job that may be tried `$maxAttempts` times and records the questions it gets
     */
    private function retryableJob(int $maxAttempts): RetryableJobInterface
    {
        return new class ($maxAttempts) extends BaseObject implements RetryableJobInterface {
            public array $asked = [];

            public function __construct(private readonly int $maxAttempts)
            {
                parent::__construct();
            }

            public function execute($queue): void
            {
            }

            public function getTtr()
            {
                return 300;
            }

            public function canRetry($attempt, $error)
            {
                $this->asked[] = [$attempt, $error];

                return $attempt < $this->maxAttempts;
            }
        };
    }
}
