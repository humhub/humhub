<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\controllers;

use humhub\components\Controller;
use humhub\widgets\MetaSearchProviderWidget;
use humhub\widgets\MetaSearchWidget;
use Yii;
use yii\web\BadRequestHttpException;

/**
 * @since 1.16
 */
class MetaSearchController extends Controller
{
    public function actionIndex()
    {
        $this->forcePostRequest();

        // Only a provider which the search menu offers to the current user may be created
        $provider = (new MetaSearchWidget())->getProviderClass(Yii::$app->request->post('provider'));
        if ($provider === null) {
            throw new BadRequestHttpException('Invalid search provider!');
        }

        return MetaSearchProviderWidget::widget([
            'provider' => $provider,
            'route' => Yii::$app->request->post('route'),
            'keyword' => Yii::$app->request->post('keyword'),
        ]);
    }
}
