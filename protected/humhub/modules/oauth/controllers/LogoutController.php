<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\oauth\models\Client;
use humhub\modules\oauth\repositories\ClientRepository;
use humhub\modules\oauth\services\IdTokenService;
use Yii;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\Response;

/**
 * The end session endpoint (OpenID Connect RP-Initiated Logout 1.0): a relying party sends the user here to sign out
 * of HumHub, see `docs/develop/concept-oauth.md` "Logout".
 *
 * Reachable for guests even when guest access is disabled.
 *
 * @since 1.20
 */
class LogoutController extends Controller
{
    private const SESSION_KEY = 'oauth.logoutRequest';

    /**
     * The parameters of the request; a cross-site POST continues with them as GET.
     */
    private const PARAMS = ['id_token_hint', 'client_id', 'post_logout_redirect_uri', 'state', 'logout_hint', 'ui_locales'];

    /**
     * @inheritdoc
     */
    public $access = ControllerAccess::class;

    /**
     * @inheritdoc
     */
    public $layout = '@humhub/modules/user/views/layouts/main';

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['index' => ['GET', 'POST'], 'confirm' => ['POST']]],
        ]);
    }

    /**
     * @inheritdoc
     */
    public function beforeAction($action)
    {
        // A relying party may post the request cross-site, without a CSRF token; the confirmation keeps it
        if ($action->id === 'index') {
            $this->enableCsrfValidation = false;
        }

        return parent::beforeAction($action);
    }

    public function actionIndex(): Response|string
    {
        // A cross-site POST arrives without the session cookie (SameSite=Lax), the same request as GET carries it
        if (Yii::$app->request->isPost) {
            $params = array_filter(array_intersect_key(Yii::$app->request->post(), array_flip(self::PARAMS)), 'is_string');
            return Yii::$app->response->redirect(Url::to(['/oauth/logout/index'] + $params), 303, false);
        }

        $hint = $this->param('id_token_hint');
        $claims = $hint === null ? null : (new IdTokenService())->parseHint($hint);
        $clientId = $this->param('client_id');
        if ($clientId !== null && $claims !== null && !in_array($clientId, $claims['aud'], true)) {
            throw new BadRequestHttpException('The client_id is not the audience of the id_token_hint.');
        }
        $client = ($clientId ?? $claims['aud'][0] ?? null) === null
            ? null
            : (new ClientRepository())->findUsableClient($clientId ?? $claims['aud'][0]);
        $target = $this->postLogoutTarget($client);

        if (Yii::$app->user->isGuest) {
            return $this->redirect($target ?? Url::home());
        }

        // Without a hint naming the signed-in user, the user is asked (RP-Initiated Logout 1.0, section 2)
        if ($claims !== null && $claims['sub'] === Yii::$app->user->getIdentity()->guid) {
            return $this->signOut($target);
        }

        Yii::$app->session->set(self::SESSION_KEY, ['userId' => (int)Yii::$app->user->id, 'target' => $target]);

        return $this->render('index', ['client' => $client]);
    }

    public function actionConfirm(): Response
    {
        $pending = Yii::$app->session->get(self::SESSION_KEY);
        Yii::$app->session->remove(self::SESSION_KEY);

        if (!is_array($pending) || (int)($pending['userId'] ?? 0) !== (int)Yii::$app->user->id
            || Yii::$app->request->post('decision') !== 'sign-out') {
            return $this->redirect(Url::home());
        }

        return $this->signOut(is_string($pending['target'] ?? null) ? $pending['target'] : null);
    }

    /**
     * Ends the HumHub session without a Single Logout redirect to an identity provider HumHub signs in with; a module
     * listening to `yii\web\User::EVENT_AFTER_LOGOUT` may still end the provider's session.
     */
    private function signOut(?string $target): Response
    {
        Yii::$app->user->logout();

        return $this->redirect($target ?? Url::home());
    }

    /**
     * @return string|null where to go after signing out: the `post_logout_redirect_uri` registered for the client, with
     * `state`; null without one
     * @throws BadRequestHttpException for one that is not registered
     */
    private function postLogoutTarget(?Client $client): ?string
    {
        $uri = $this->param('post_logout_redirect_uri');
        if ($uri === null) {
            return null;
        }

        if (!$client instanceof Client || !in_array($uri, $client->getPostLogoutRedirectUris(), true)) {
            throw new BadRequestHttpException(Yii::t('OauthModule.base', 'The address to return to after signing out is not registered for this app.'));
        }

        $state = $this->param('state');
        return $state === null ? $uri : $uri . (str_contains($uri, '?') ? '&' : '?') . http_build_query(['state' => $state]);
    }

    private function param(string $name): ?string
    {
        $value = Yii::$app->request->get($name);
        return is_string($value) && $value !== '' ? $value : null;
    }
}
