<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\controllers;

use Exception;
use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\notification\events\UnreadCountChangedEvent;
use humhub\modules\notification\models\forms\FilterForm;
use humhub\modules\notification\models\Notification;
use Throwable;
use Yii;
use yii\db\IntegrityException;
use yii\web\HttpException;

/**
 * ListController
 *
 * @since 0.5
 */
class ListController extends Controller
{
    /**
     * Number of notifications per request, see also `humhub.notification.js`
     */
    private const PAGE_SIZE = 6;

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    /**
     * Returns a List of all notifications for an user
     * @throws Throwable
     */
    public function actionIndex()
    {
        $user = Yii::$app->user->getIdentity();
        $lastEntryId = (int) Yii::$app->request->get('from', 0);
        $shownCount = 0;
        $output = "";

        // Load further batches if entries are skipped, otherwise the list may stay too short to be scrollable
        do {
            $from = $lastEntryId;
            $notifications = Notification::loadMore($from, self::PAGE_SIZE);

            foreach ($notifications as $notification) {
                try {
                    $baseModel = $notification->getBaseModel();

                    if (!$baseModel || !$baseModel->validate()) {
                        throw new IntegrityException('Invalid base model found for notification');
                    }

                    // Keep hidden notifications, the user may regain access
                    if ($baseModel->isSourceViewableBy($user)) {
                        $output .= $baseModel->render();
                        $notification->update();
                        $shownCount++;
                    }

                    $lastEntryId = $notification->id;
                } catch (IntegrityException $ie) {
                    $notification->delete();
                    Yii::warning('Deleted inconsistent notification with id ' . $notification->id . '. ' . $ie->getMessage());
                } catch (Exception $e) {
                    Yii::error('Could not display notification: ' . $notification->id . '(' . $e . ')');
                }
            }

            $hasMore = count($notifications) === self::PAGE_SIZE;
        } while ($hasMore && $shownCount < self::PAGE_SIZE && $lastEntryId !== $from);

        $this->asJson([
            'newNotifications' => Notification::findUnseen()->count(),
            'lastEntryId' => $lastEntryId,
            'output' => $output,
            // A counter lower than the page size tells the client that there are no further entries
            'counter' => $hasMore ? self::PAGE_SIZE : min($shownCount, self::PAGE_SIZE - 1),
        ]);
    }

    /**
     * Marks notifications as seen (only the filtered ones when filter params are posted)
     * @throws HttpException
     */
    public function actionMarkAsSeen()
    {
        $this->forcePostRequest();

        $filterForm = new FilterForm();
        $filterForm->load(Yii::$app->request->post());
        $count = $filterForm->markAsSeen();

        if ($count > 0) {
            UnreadCountChangedEvent::triggerChanged(Yii::$app->user->getIdentity());
        }

        return $this->asJson([
            'success' => true,
            'count' => $count,
            'unseenCount' => Notification::findUnseen()->count(),
        ]);
    }

    /**
     * Returns a JSON array which contains
     * - Number of new / unread notification
     *
     * @return array JSON array
     * @throws Throwable
     */
    public static function getUpdates(): array
    {
        return ['newNotifications' => Notification::findUnseen()->count()];
    }
}
