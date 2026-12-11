<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\live\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\live\driver\MercurePushDriver;
use Yii;
use yii\filters\VerbFilter;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Renews the Mercure subscription for the signed-in user.
 *
 * @since 1.20
 */
class MercureController extends Controller
{
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function behaviors(): array
    {
        return array_merge(parent::behaviors(), [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['token' => ['GET']],
            ],
        ]);
    }

    public function actionToken(): Response
    {
        $driver = Yii::$app->live->driver;
        if (!$this->module->isActive || !$driver instanceof MercurePushDriver) {
            throw new NotFoundHttpException();
        }
        if (Yii::$app->user->mustChangePassword()) {
            throw new ForbiddenHttpException();
        }

        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        return $this->asJson(['jwt' => $driver->getSubscriberToken()]);
    }
}
