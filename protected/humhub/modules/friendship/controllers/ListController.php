<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2016 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\friendship\controllers;

use Exception;
use Yii;
use yii\web\HttpException;
use humhub\modules\user\models\User;
use humhub\modules\friendship\models\Friendship;
use humhub\modules\friendship\Module;
use humhub\components\Controller;
use humhub\modules\user\widgets\UserListBox;

/**
 * ListController
 *
 * @property Module $module
 * @since 1.1
 * @author luke
 */
class ListController extends Controller
{
    /**
     * @inheritdoc
     * @throws HttpException
     */
    public function beforeAction($action)
    {
        if (!$this->module->isFriendshipEnabled()) {
            throw new HttpException(404, 'Friendship system is not enabled!');
        }

        return parent::beforeAction($action);
    }

    /**
     * Returns an list of all friends of a user
     *
     * @throws HttpException
     * @throws Exception
     */
    public function actionPopup()
    {
        $user = User::findOne(['id' => Yii::$app->request->get('userId'), 'status' => User::STATUS_ENABLED]);
        if ($user === null) {
            throw new HttpException(404, 'Could not find user!');
        }

        // Same restriction as on the profile of the user
        if (Yii::$app->user->isGuest && $user->visibility != User::VISIBILITY_ALL) {
            throw new HttpException(401, Yii::t('UserModule.profile', 'You need to login to view this user profile!'));
        }

        $query = Friendship::getFriendsQuery($user)->visible();

        $title = '<strong>' . Yii::t('FriendshipModule.base', 'Friends') . '</strong>';

        return $this->renderAjaxContent(UserListBox::widget(['query' => $query, 'title' => $title]));
    }

}
