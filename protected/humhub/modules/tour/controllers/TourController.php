<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\tour\controllers;

use humhub\components\Controller;
use humhub\modules\tour\TourConfig;
use humhub\modules\user\models\User;
use Yii;

/**
 * TourController
 *
 * @author andystrobel
 * @package humhub.modules_core.tour.controllers
 * @since 0.5
 */
class TourController extends Controller
{
    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            ['login'],
        ];
    }

    /**
     * Update user settings for completed tours
     */
    public function actionTourCompleted(): void
    {
        // get Tour ID from the completed tour
        $tourId = Yii::$app->request->post('tour_id');

        if (!TourConfig::IsCurrentRouteAcceptable($tourId)) {
            return;
        }

        // set tour status to seen for current user
        Yii::$app->getModule('tour')->settings->user()->set($tourId, true);
    }

    public function actionHidePanel(): void
    {
        $this->forcePostRequest();

        // set tour status to seen for current user
        Yii::$app->getModule('tour')->settings->user()->set('hideTourPanel', true);
    }

    /**
     * Admin Welcome Lightbox
     */
    public function actionWelcome()
    {
        /** @var User $user */
        $user = Yii::$app->user->getIdentity();

        if (
            Yii::$app->getModule('tour')->settings->user($user)->get('showWelcome')
            && $user->load(Yii::$app->request->post())
            && $user->save(true, ['tagsField'])
            && ($profile = $user->profile)
            && $profile->load(Yii::$app->request->post())
            && $profile->save(true, ['firstname', 'lastname', 'title', 'birthday', 'birthday_hide_year', 'phone_work', 'mobile'])
        ) {
            Yii::$app->getModule('tour')->settings->contentContainer($user)->set('welcome', true);
            return $this->redirect(['/dashboard/dashboard']);
        }

        return $this->renderAjax('welcome', [
            'user' => $user,
        ]);
    }
}
