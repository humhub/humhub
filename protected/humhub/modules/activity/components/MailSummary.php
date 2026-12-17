<?php

namespace humhub\modules\activity\components;

use humhub\components\mail\Mailer;
use humhub\libs\SafeBaseUrl;
use humhub\modules\activity\models\Activity;
use humhub\modules\activity\Module;
use humhub\modules\activity\services\RenderService;
use humhub\modules\notification\components\NotificationPrivacy;
use humhub\modules\notification\services\NotificationListService;
use humhub\modules\user\models\User;
use Throwable;
use Yii;
use yii\base\Component;
use yii\db\Expression;

class MailSummary extends Component
{
    /**
     * Intervals
     */
    public const INTERVAL_NONE = 0;
    public const INTERVAL_HOURLY = 1;
    public const INTERVAL_DAILY = 2;
    public const INTERVAL_WEEKLY = 3;
    public const INTERVAL_MONTHLY = 4;

    /**
     * @var User the user
     */
    public $user;

    /**
     * @var int the interval of this summary
     */
    public $interval;

    /**
     * @var int the maximum number of activities in the e-mail summary
     */
    public $maxActivityCount = 50;

    /**
     * @var string the mail summary layout file for html mails
     */
    public $layout = '@activity/views/mails/mailSummary';

    /**
     * @var string the mail summary layout file for plaintext mails
     */
    public $layoutPlaintext = '@activity/views/mails/plaintext/mailSummary';

    public ?string $lastSummaryDate = null;

    /**
     * Sends the summary mail to the user, in the user's language: the activities since the last
     * summary, plus a line with the number of unread notifications. Nothing is sent without
     * activities.
     *
     * Under the notification privacy mode ({@see NotificationPrivacy::current()}) "Hide content"
     * each activity shows its sentence without content and without its Space; under "Minimal"
     * the mail only tells the number of new activities.
     *
     * @return bool whether a mail was sent
     */
    public function send()
    {
        if ($this->user === null || empty($this->user->email)) {
            return false;
        }

        Yii::$app->i18n->setUserLocale($this->user);

        $privacy = NotificationPrivacy::current();
        $activities = $this->getActivities();
        $outputHtml = '';
        $outputPlaintext = '';

        if ($privacy !== NotificationPrivacy::Minimal) {
            // Rendered before the mail, with links to the Base URL as in the mail views
            [$outputHtml, $outputPlaintext] = Mailer::runWithBaseUrl(function () use ($activities, $privacy): array {
                $html = $text = '';
                foreach ($activities as $record) {
                    try {
                        $renderService = new RenderService($record, $privacy);

                        $html .= $renderService->getMailHtml();
                        $text .= $renderService->getMailText();
                    } catch (Throwable $e) {
                        // Skip an activity whose target is gone, see ActivityBox::renderActivity()
                        Yii::warning('Could not render Activity #' . $record->id . ': ' . $e->getMessage(), 'activity');
                    }
                }

                return [$html, $text];
            });
        }

        if ($privacy === NotificationPrivacy::Minimal ? $activities === [] : empty($outputHtml)) {
            Yii::$app->i18n->autosetLocale();
            return false;
        }

        $previousParams = array_intersect_key(Yii::$app->view->params, array_flip(['showUnsubscribe', 'unsubscribeUrl']));
        try {
            Yii::$app->view->params['showUnsubscribe'] = true;
            Yii::$app->view->params['unsubscribeUrl'] = SafeBaseUrl::to(['/activity/user'], true);
            $mail = Yii::$app->mailer->compose([
                'html' => $this->layout,
                'text' => $this->layoutPlaintext,
            ], [
                'activities' => $outputHtml,
                'activitiesPlaintext' => $outputPlaintext,
                'unseenNotificationCount' => NotificationListService::unseenCount($this->user),
                'activityCount' => count($activities),
                'privacy' => $privacy,
            ]);

            $mail->setTo($this->user->email);
            $mail->setSubject($this->getSubject());
            if ($mail->send()) {
                $this->setLastSummaryDate();
                return true;
            }
        } catch (Throwable $ex) {
            Yii::error('Could not send mail to: ' . $this->user->email . ' - Error:  ' . $ex->getMessage());
        } finally {
            unset(Yii::$app->view->params['showUnsubscribe'], Yii::$app->view->params['unsubscribeUrl']);
            Yii::$app->view->params = array_merge(Yii::$app->view->params, $previousParams);
            Yii::$app->i18n->autosetLocale();
        }

        return false;
    }

    private function getSubject()
    {
        return match ($this->interval) {
            self::INTERVAL_DAILY => Yii::t('ActivityModule.base', 'Your daily summary'),
            self::INTERVAL_WEEKLY => Yii::t('ActivityModule.base', 'Your weekly summary'),
            self::INTERVAL_MONTHLY => Yii::t('ActivityModule.base', 'Your monthly summary'),
            default => Yii::t('ActivityModule.base', 'Latest news'),
        };
    }

    /**
     * @return Activity[]
     */
    public function getActivities(): array
    {
        $query = Activity::find();
        $query->defaultScopes($this->user);
        $query->andWhere(['>', 'activity.created_at', $this->getLastSummaryDate()]);
        $query->subscribedContentContainers($this->user);
        $query->mailLimitContentContainer($this->user);
        $query->mailLimitTypes($this->user);
        $query->limit($this->maxActivityCount);

        return $query->all();
    }

    private function setLastSummaryDate(): void
    {
        static::getModule()->settings->user($this->user)->set('mailSummaryLast', time());
    }

    /**
     * @return string|Expression of the last summary mail
     */
    private function getLastSummaryDate()
    {
        if ($this->lastSummaryDate !== null) {
            return $this->lastSummaryDate;
        }

        $lastSent = (int)static::getModule()->settings->user($this->user)->get('mailSummaryLast');
        if (empty($lastSent)) {
            $hours = match ($this->interval) {
                static::INTERVAL_DAILY => 24,
                static::INTERVAL_WEEKLY => 7 * 24,
                static::INTERVAL_MONTHLY => 30 * 24,
                static::INTERVAL_HOURLY => 1,
                default => 1,
            };

            $lastSent = new Expression('NOW() - INTERVAL ' . $hours . ' HOUR');
        } else {
            $lastSent = date('Y-m-d G:i:s', $lastSent);
        }

        return $lastSent;
    }

    private static function getModule(): Module
    {
        return Yii::$app->getModule('activity');
    }
}
