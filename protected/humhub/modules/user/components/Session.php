<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\components;

use Exception;
use humhub\components\Request as HumHubRequest;
use Yii;
use yii\db\Expression;
use yii\web\DbSession;
use yii\web\ErrorHandler;
use yii\web\Request;
use yii\db\Query;

/**
 * @inheritdoc
 */
class Session extends DbSession
{
    /**
     * @since 1.20
     */
    public const TABLE = 'user_http_session';

    /**
     * @inheritdoc
     */
    public $sessionTable = self::TABLE;

    /**
     * @var string|null ID of the session this request read last
     */
    private ?string $readId = null;

    /**
     * @var string|null data of the session this request read last
     */
    private ?string $readData = null;

    /**
     * @var string|null data of the session a background request read, see writeSession()
     */
    private ?string $backgroundSessionData = null;

    /**
     * Returns all current logged in users.
     *
     * @return ActiveQueryUser
     */
    public static function getOnlineUsers()
    {
        $query = \humhub\modules\user\models\User::find();
        $query->leftJoin('user_http_session', 'user_http_session.user_id=user.id');
        $query->andWhere(['IS NOT', 'user_http_session.user_id', new Expression('NULL')]);
        $query->andWhere(['>', 'user_http_session.expire', time()]);
        return $query;
    }

    /**
     * @inheritDoc
     */
    public function getTimeout()
    {
        return (int) Yii::$app->user->authTimeout;
    }

    /**
     * @inheritDoc
     */
    public function getCookieParams()
    {
        $params = parent::getCookieParams();
        if (Yii::$app->request->autoEnsureSecureConnection
            && Yii::$app->request->isSecureConnection) {
            $params['secure'] = true;
        }
        return $params;
    }

    /**
     * @inheritdoc
     */
    public function readSession($id)
    {
        $data = parent::readSession($id);

        $this->readId = $id;
        $this->readData = $data;
        $this->backgroundSessionData = $this->isBackgroundRequest() && is_string($data) ? $data : null;

        return $data;
    }

    /**
     * @inheritdoc
     */
    public function set($key, $value): void
    {
        if ($this->isBackgroundRequest() && $key === Yii::$app->user->authTimeoutParam) {
            return;
        }

        parent::set($key, $value);
    }

    /**
     * @inheritdoc
     */
    public function writeSession($id, $data)
    {
        // exception must be caught in session write handler
        // http://us.php.net/manual/en/function.session-set-save-handler.php
        try {
            $userId = Yii::$app->user->getIsGuest() ? null : (int)Yii::$app->user->id;

            if ($this->isBackgroundRequest()) {
                // Save polling state without extending expiry or overwriting newer session data.
                if ($userId !== null && $this->backgroundSessionData !== null && $data !== $this->backgroundSessionData) {
                    $this->db->createCommand()->update(
                        $this->sessionTable,
                        ['data' => $data],
                        ['and', ['id' => $id, 'user_id' => $userId, 'data' => $this->backgroundSessionData], ['>', 'expire', time()]],
                    )->execute();
                }

                return true;
            }

            $hasLoginColumns = $this->hasLoginColumns();
            $row = (new Query())->select($hasLoginColumns ? ['id', 'user_id', 'user_agent'] : ['id', 'user_id'])
                ->from($this->sessionTable)
                ->where(['id' => $id])
                ->createCommand($this->db)
                ->queryOne();

            $fields = [
                'data' => $data,
                'expire' => time() + $this->getTimeout(),
                'user_id' => $userId,
            ];

            // DbSession::regenerateID() copies the guest row on login, so a login is the change of the user
            if ($userId !== null && ($row === false || (int)$row['user_id'] !== $userId) && $hasLoginColumns) {
                $fields['logged_in_at'] = time();
                $fields['user_agent'] = $this->getUserAgent();
            } elseif ($userId !== null && $hasLoginColumns && $row['user_agent'] === null) {
                // Sessions started before the columns existed: a session belongs to one browser, so
                // its current user agent is the right one; the login time stays unknown
                $fields['user_agent'] = $this->getUserAgent();
            }

            // Sessions are not locked, so what this request read may be outdated by now. If it changed nothing, writing
            // the data back would remove what a parallel request stored in the meantime: only renew the expiry.
            if ($data !== '' && $id === $this->readId && $data === $this->readData) {
                unset($fields['data']);
                $this->db->createCommand()
                    ->update($this->sessionTable, $fields, ['id' => $id])
                    ->execute();

                return true;
            }

            // Atomic INSERT ... ON DUPLICATE KEY UPDATE: concurrent requests with the same (new or expired)
            // session ID must not fail with a duplicate key error, as an INSERT after the SELECT above would.
            $this->db->createCommand()
                ->upsert($this->sessionTable, array_merge(['id' => $id], $fields), $fields)
                ->execute();
        } catch (Exception $e) {
            // A session write handler must not produce output, as it may run mid-request (e.g. session_regenerate_id()).
            // Also log to the PHP error log, as the Yii log targets may fail as well (e.g. DbTarget).
            Yii::error($e, 'user');
            error_log(ErrorHandler::convertExceptionToString($e));

            return false;
        }

        return true;
    }

    private function isBackgroundRequest(): bool
    {
        $request = Yii::$app->getRequest();

        return $request instanceof HumHubRequest && $request->getIsBackgroundRequest()
            && !Yii::$app->user->getHasRememberedLogin();
    }

    /**
     * The code may run before the migration adding the columns, e.g. during an update
     */
    private function hasLoginColumns(): bool
    {
        return $this->db->getTableSchema($this->sessionTable)?->getColumn('logged_in_at') !== null;
    }

    private function getUserAgent(): ?string
    {
        $userAgent = Yii::$app->request instanceof Request ? Yii::$app->request->getUserAgent() : null;

        return empty($userAgent) ? null : mb_substr($userAgent, 0, 255);
    }
}
