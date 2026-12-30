<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\components\captcha;

use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\ChallengeOptions;
use AltchaOrg\Altcha\Hasher\Algorithm;
use DateInterval;
use DateTimeImmutable;
use humhub\components\captcha\AltchaCaptchaValidator;
use humhub\tests\codeception\unit\components\MutexMock;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\DynamicModel;

class AltchaCaptchaValidatorTest extends HumHubDbTestCase
{
    protected $fixtureConfig = ['default'];

    protected function _before()
    {
        parent::_before();
        Yii::$app->cache->flush();
    }

    public function testSolutionIsAccepted(): void
    {
        $this->assertTrue($this->createModel($this->encode($this->createSolution()))->validate());
    }

    public function testInvalidSolutionIsRejected(): void
    {
        $solution = $this->createSolution();
        $solution['number']++;

        $this->assertFalse($this->createModel($this->encode($solution))->validate());
        $this->assertFalse($this->createModel('')->validate());
        $this->assertFalse($this->createModel('garbage')->validate());
    }

    public function testExpiredSolutionIsRejected(): void
    {
        $solution = $this->createSolution((new DateTimeImmutable())->sub(new DateInterval('PT1S')));

        $this->assertFalse($this->createModel($this->encode($solution))->validate());
    }

    public function testSolutionCannotBeReused(): void
    {
        $payload = $this->encode($this->createSolution());

        $this->assertTrue($this->createModel($payload)->validate());

        // A new model, e.g. the same form submitted again in another request
        $model = $this->createModel($payload);
        $this->assertFalse($model->validate());
        $this->assertTrue($model->hasErrors('captcha'));
    }

    public function testReencodedSolutionCannotBeReused(): void
    {
        $solution = $this->createSolution();

        $this->assertTrue($this->createModel($this->encode($solution))->validate());

        $reordered = array_reverse($solution, true);
        $this->assertFalse($this->createModel(base64_encode(json_encode($reordered, JSON_PRETTY_PRINT)))->validate());
        $this->assertFalse($this->createModel($this->encode($solution + ['extra' => 1]))->validate());
    }

    public function testSolutionCanBeValidatedAgainOnTheSameModel(): void
    {
        $model = $this->createModel($this->encode($this->createSolution()));

        // e.g. validate() before save(), or save() called twice
        $this->assertTrue($model->validate());
        $this->assertTrue($model->validate());
    }

    public function testSolutionIsRejectedIfStoredByConcurrentRequest(): void
    {
        $payload = $this->encode($this->createSolution());

        $mutex = new MutexMock();
        Yii::$app->set('mutex', $mutex);

        // While this request waits for the lock, a concurrent request accepts the same solution
        $mutex->onAcquire = function () use ($payload, $mutex): void {
            $mutex->onAcquire = null;
            $this->assertTrue($this->createModel($payload)->validate());
        };

        $this->assertFalse($this->createModel($payload)->validate());
    }

    public function testSolutionIsRejectedIfLockIsNotAvailable(): void
    {
        Yii::$app->set('mutex', new MutexMock(['available' => false]));

        $this->assertFalse($this->createModel($this->encode($this->createSolution()))->validate());
    }

    private function createModel(string $payload): DynamicModel
    {
        $model = new DynamicModel(['captcha' => $payload]);
        $model->addRule('captcha', AltchaCaptchaValidator::class);

        return $model;
    }

    private function createSolution(?DateTimeImmutable $expires = null): array
    {
        $altcha = new Altcha(AltchaCaptchaValidator::getHmacKey());
        $challenge = $altcha->createChallenge(new ChallengeOptions(
            algorithm: Algorithm::SHA256,
            maxNumber: 1000,
            expires: $expires ?? (new DateTimeImmutable())->add(new DateInterval('PT5M')),
        ));

        $solution = $altcha->solveChallenge($challenge->challenge, $challenge->salt, Algorithm::SHA256, $challenge->maxNumber);
        $this->assertInstanceOf(\AltchaOrg\Altcha\Solution::class, $solution);

        return [
            'algorithm' => $challenge->algorithm,
            'challenge' => $challenge->challenge,
            'number' => $solution->number,
            'salt' => $challenge->salt,
            'signature' => $challenge->signature,
        ];
    }

    private function encode(array $solution): string
    {
        return base64_encode(json_encode($solution));
    }
}
