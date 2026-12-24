<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2016 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets;

use humhub\components\InstallationState;
use humhub\components\VueExtensions;
use humhub\helpers\DeviceDetectorHelper;
use humhub\helpers\MobileAppHelper;
use humhub\modules\admin\widgets\TrackingWidget;
use humhub\modules\tour\widgets\Tour;
use humhub\widgets\modal\GlobalConfirmModal;
use humhub\widgets\modal\GlobalModal;
use Yii;

/**
 * LayoutAddons are inserted at the end of all layouts (standard or login).
 *
 * @since 1.1
 * @author Luke
 */
class LayoutAddons extends BaseStack
{
    /**
     * @inheritdoc
     */
    public function init(): void
    {
        if (!Yii::$app->request->isPjax) {
            $this->addWidget(GlobalModal::class);
            $this->addWidget(GlobalConfirmModal::class);

            if (Yii::$app->installationState->hasState(InstallationState::STATE_INSTALLED)) {
                $this->addWidget(Tour::class);
                $this->addWidget(TrackingWidget::class);
            }

            $this->addWidget(LoaderWidget::class, ['show' => false, 'id' => 'humhub-ui-loader-default']);
            $this->addWidget(StatusBar::class);
            if (Yii::$app->installationState->hasState(InstallationState::STATE_INSTALLED)
                && Yii::$app->params['enablePjax']) {
                $this->addWidget(PjaxLayoutContent::class);
            }
        }

        parent::init();

        if (Yii::$app->installationState->hasState(InstallationState::STATE_INSTALLED)) {
            // The modules extending islands on every page load their bundles
            VueExtensions::register($this->getView(), VueExtensions::PAGE);

            // If the mobile app Opener page is open (after login and switching instance)
            if (DeviceDetectorHelper::appOpenerState()) {
                MobileAppHelper::registerHideOpenerScript();
            }

            if (Yii::$app->session->has(MobileAppHelper::SESSION_VAR_SHOW_OPENER)) {
                MobileAppHelper::registerShowOpenerScript();
                Yii::$app->session->remove(MobileAppHelper::SESSION_VAR_SHOW_OPENER);
            }
        }

    }
}
