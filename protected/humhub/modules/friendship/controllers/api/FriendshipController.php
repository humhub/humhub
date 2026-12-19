<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\friendship\controllers\api;

use humhub\components\api\BaseController;
use humhub\modules\friendship\models\Friendship;
use humhub\modules\friendship\Module;
use humhub\modules\friendship\serializers\FriendshipSerializer;
use humhub\modules\user\models\User;
use Yii;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;

/**
 * The caller's friendship with a user (see `docs/develop/concept-api.md`), consumed by the
 * `FriendshipButton` island.
 *
 * ## One resource, two verbs
 *
 * The same shape the space membership endpoint has, for the same reason: every transition the
 * button offers is either affirming or removing a relationship, so there are two writing verbs
 * instead of one action per button.
 *
 * - `PUT` **affirms** it: sending a request, or accepting the one this user sent. Which of the
 *   two it is follows from the current state — the server decides.
 * - `DELETE` **removes** it: withdrawing a sent request, denying a received one, or ending the
 *   friendship.
 *
 * Both answer the new state, in the same shape `GET` returns.
 *
 * A request is only sent to, and accepted from, a user the caller may see and who has not
 * blocked them (`403` otherwise, as for following, see
 * {@see \humhub\modules\user\controllers\api\FollowController}); an existing friendship or
 * request can always be removed.
 *
 * ## Why this replaces a re-render
 *
 * The server-rendered friendship button was re-rendered after every transition, which meant
 * its presentation options travelled to the client and back (hardened in #8381). With the state
 * as data, nothing but the state crosses the wire — see the widget's own docblock.
 *
 * @property Module $module
 * @since 1.20
 */
class FriendshipController extends BaseController
{
    /**
     * @inheritdoc
     */
    protected bool $allowSessionAuth = true;

    /**
     * @inheritdoc
     */
    protected array $scopes = ['state' => 'users:read', '*' => 'users:write'];

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return ArrayHelper::merge(parent::behaviors(), [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'state' => ['GET', 'HEAD'],
                    'affirm' => ['PUT'],
                    'remove' => ['DELETE'],
                ],
            ],
        ]);
    }

    /**
     * @inheritdoc
     * @throws HttpException the friendship system can be switched off entirely, in which case
     *         these endpoints do not exist — same answer the web controller gives. Checked
     *         after the parent has run the API guard and the authentication, so the answer
     *         follows the same rules as every other API error.
     */
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        if (!$this->module->isFriendshipEnabled()) {
            throw new NotFoundHttpException(
                Yii::t('FriendshipModule.base', 'Friendship system is not enabled!'),
            );
        }

        return true;
    }

    /**
     * The caller's friendship state with the given user.
     */
    public function actionState($id)
    {
        return FriendshipSerializer::state($this->findUser((int)$id));
    }

    /**
     * Sends a friendship request, or accepts the one this user sent — whichever the current
     * state calls for.
     *
     * Idempotent like {@see self::actionRemove()}: affirming what is already affirmed (friends,
     * or a request of the caller's still waiting for an answer) changes nothing and answers
     * the state, so a client acting on a stale view ends up with the truth rather than an
     * error.
     */
    public function actionAffirm($id)
    {
        $user = $this->findUser((int)$id);
        $state = FriendshipSerializer::state($user)['state'];

        if ($state !== FriendshipSerializer::STATE_NONE && $state !== FriendshipSerializer::STATE_REQUEST_RECEIVED) {
            // Already friends, or already waiting for an answer - nothing to affirm, the state
            // says so.
            return FriendshipSerializer::state($user);
        }

        // Only to a visible, active user who has not blocked the caller - a request makes the
        // caller follow the user, accepting one makes them friends.
        if (!User::find()->available()->andWhere(['user.id' => $user->id])->exists()) {
            throw new ForbiddenHttpException();
        }

        // One call for both: a request where there is none, the accepting counterpart where
        // this user already sent one (see Friendship::afterSave()).
        Friendship::add(Yii::$app->user->getIdentity(), $user);

        return FriendshipSerializer::state($user);
    }

    /**
     * Removes the friendship: withdrawing a sent request, denying a received one, or ending an
     * existing friendship.
     */
    public function actionRemove($id)
    {
        $user = $this->findUser((int)$id);

        if (FriendshipSerializer::state($user)['state'] === FriendshipSerializer::STATE_NONE) {
            // Nothing to remove; answering the state rather than an error keeps the client's
            // view correct when it acts on a stale one.
            return FriendshipSerializer::state($user);
        }

        Friendship::cancel(Yii::$app->user->getIdentity(), $user);

        return FriendshipSerializer::state($user);
    }

    /**
     * A friendship is between the caller and somebody else — there is no friendship resource
     * for the caller themselves, and the button is not rendered there either
     * ({@see \humhub\modules\friendship\widgets\FriendshipButton::isVisibleForUser()}).
     *
     * @throws NotFoundHttpException for an unknown user
     * @throws ForbiddenHttpException for the caller's own user
     */
    protected function findUser(int $id): User
    {
        $user = User::findOne(['id' => $id]);

        if ($user === null) {
            throw new NotFoundHttpException();
        }

        if ($user->isCurrentUser()) {
            throw new ForbiddenHttpException();
        }

        return $user;
    }
}
