<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\commands;

use humhub\modules\oauth\Module;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * OAuth server maintenance.
 *
 * @since 1.20
 */
class OauthController extends Controller
{
    /**
     * @var bool replace the current and the next key pair at once, after a compromise
     */
    public $compromised = false;

    /**
     * @inheritdoc
     */
    public function options($actionID)
    {
        return array_merge(parent::options($actionID), $actionID === 'rotate-key' ? ['compromised'] : []);
    }

    /**
     * Signs with the next key pair, which the JWKS published ahead, and creates a new next one. Access tokens signed
     * with the old key become invalid; clients refresh them. `--compromised` replaces both key pairs at once.
     */
    public function actionRotateKey(): int
    {
        $keyStore = Module::instance()->getKeyStore();

        if ($keyStore->isOverridden()) {
            $this->stderr("The key pair is configured outside the database; rotate it there.\n");
            return ExitCode::CONFIG;
        }

        $keyStore->rotateKeyPair((bool)$this->compromised);
        $this->stdout('New key id: ' . $keyStore->getKeyId() . "\n");

        return ExitCode::OK;
    }
}
