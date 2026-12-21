<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2025 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\controllers;

use humhub\components\behaviors\AccessControl;
use humhub\components\Controller;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\models\ContentContainer;
use humhub\modules\content\models\forms\ShareIntendTargetForm;
use humhub\modules\space\helpers\CreateContentPermissionHelper;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use humhub\modules\user\models\UserPicker;
use Yii;
use yii\web\HttpException;

/**
 * Allows sharing files from the mobile app
 *
 * @since 1.17.2
 */
abstract class ShareIntendController extends Controller
{
    abstract public function actionCreate();

    abstract protected function getCreatePermissionClass(): string;

    private const SESSION_KEY_TARGET_GUID = 'shareIntendTargetGuid';

    public ?ContentContainerActiveRecord $shareTarget = null;

    public function behaviors()
    {
        return [
            'acl' => [
                'class' => AccessControl::class,
            ],
        ];
    }

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        \humhub\modules\file\controllers\ShareIntendController::checkShareFileGuids();

        if (!in_array($action->id, ['index', 'container-search-json'])) {
            $this->initShareTarget();
        }
        return true;
    }

    private function initShareTarget(): void
    {
        $shareTargetGuid = Yii::$app->session->get(self::SESSION_KEY_TARGET_GUID);
        $shareTarget = ContentContainer::findRecord($shareTargetGuid);
        if (!$shareTarget instanceof ContentContainerActiveRecord || !$this->canShareIn($shareTarget)) {
            // Same answer for a target the user may not share in as for a missing one
            Yii::$app->session->remove(self::SESSION_KEY_TARGET_GUID);
            throw new HttpException('500', 'No target to share found!');
        }
        $this->shareTarget = $shareTarget;
    }

    /**
     * Only the targets offered by actionContainerSearchJson() are allowed
     */
    private function canShareIn(ContentContainerActiveRecord $target): bool
    {
        if ($target instanceof Space) {
            return $target->status == Space::STATUS_ENABLED
                && $target->isMember()
                && !$target->isBlockedForUser()
                && $target->can($this->getCreatePermissionClass());
        }

        return $target instanceof User
            && $target->is(Yii::$app->user->getIdentity())
            && ShareIntendTargetForm::canPostInOwnProfile();
    }

    public function actionIndex()
    {
        Yii::$app->session->remove(self::SESSION_KEY_TARGET_GUID);

        $model = new ShareIntendTargetForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->set(self::SESSION_KEY_TARGET_GUID, $model->targetContainerGuid);
            $this->initShareTarget();

            return $this->actionCreate();
        }

        return $this->renderAjax('@content/views/share-intend/index', [
            'model' => $model,
            'fileList' => \humhub\modules\file\controllers\ShareIntendController::getShareFileGuids(),
        ]);
    }

    public function actionContainerSearchJson()
    {
        $containers = CreateContentPermissionHelper::findSpaces(
            $this->getCreatePermissionClass(),
            Yii::$app->request->get('keyword'),
            Yii::$app->user->identity,
        );

        if (ShareIntendTargetForm::canPostInOwnProfile()) {
            $currentUser = UserPicker::asJSON(Yii::$app->user->identity);
            $currentUser['text'] = Yii::t('base', 'My Profile');
            array_unshift($containers, $currentUser);
        }

        return $this->asJson($containers);
    }
}
