<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2025 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components\captcha;

use AltchaOrg\Altcha\Altcha;
use Exception;
use JsonException;
use Yii;
use yii\validators\Validator;

/**
 * @since 1.18
 */
class AltchaCaptchaValidator extends Validator
{
    /**
     * @var bool whether to skip this validator if the input is empty.
     */
    public $skipOnEmpty = false;

    /**
     * @var array challenges whose solutions this validator accepted, so the same model can be validated again
     */
    private array $acceptedChallenges = [];

    /**
     * @inheritdoc
     */
    public function validateAttribute($model, $attribute): void
    {
        $errorMessage = null;
        if ($model->{$attribute}) {
            try {
                $decodedValue = base64_decode((string)$model->{$attribute}, true);
                if ($decodedValue === false) {
                    $errorMessage = 'Invalid base64 encoding';
                } else {
                    $payload = json_decode($decodedValue, true, 512, JSON_THROW_ON_ERROR);
                    $altcha = new Altcha(static::getHmacKey());
                    if ($altcha->verifySolution($payload, true)) {
                        if ($this->markAsUsed($payload)) {
                            return;
                        }
                        $errorMessage = 'Solution has already been used';
                    }
                }
            } catch (JsonException $e) {
                $errorMessage = 'JSON decode error: ' . $e->getMessage();
            } catch (Exception $e) {
                $errorMessage = 'Undefined error: ' . $e->getMessage();
            }
        }

        if ($errorMessage) {
            Yii::error(sprintf(
                'AltchaCaptcha verification error: %s (Model: %s, Attribute: %s, Value length: %d)',
                $errorMessage,
                $model::class,
                $attribute,
                strlen((string)$model->{$attribute}),
            ));
        }

        $this->addError(
            $model,
            $attribute,
            Yii::t('base', 'We couldn\'t verify that you\'re human. Please check the box again.'),
        );
    }

    /**
     * Makes sure a solved challenge is accepted only once, until it expires.
     *
     * @param array $payload a verified solution payload
     * @return bool whether the solution was not used before
     */
    private function markAsUsed(array $payload): bool
    {
        // The verified challenge is unique per issued challenge, unlike the encoded payload
        $challenge = $payload['challenge'];
        if (isset($this->acceptedChallenges[$challenge])) {
            return true;
        }

        $expires = $this->getExpires($payload);
        if ($expires === null) {
            return false;
        }

        $key = 'altcha-solution-' . hash('sha256', $challenge);
        $mutex = Yii::$app->mutex;
        if (!$mutex->acquire($key, 5)) {
            return false;
        }

        try {
            if (!Yii::$app->cache->add($key, true, max(1, $expires - time() + 1))) {
                return false;
            }
        } finally {
            $mutex->release($key);
        }

        $this->acceptedChallenges[$challenge] = true;

        return true;
    }

    private function getExpires(array $payload): ?int
    {
        $query = explode('?', (string)$payload['salt'], 2)[1] ?? '';
        parse_str($query, $params);

        return isset($params['expires']) && is_numeric($params['expires']) ? (int)$params['expires'] : null;
    }

    public static function getHmacKey(): ?string
    {
        $secretKey = Yii::$app->settings->get('captcha.altcha.hmacKey');

        if (!$secretKey) {
            try {
                $secretKey = bin2hex(random_bytes(32));
                Yii::$app->settings->set('captcha.altcha.hmacKey', $secretKey);
            } catch (Exception $e) {
                Yii::error('AltchaCaptcha failed to generate secret key: ' . $e->getMessage());
                return null;
            }
        }

        return $secretKey;
    }
}
