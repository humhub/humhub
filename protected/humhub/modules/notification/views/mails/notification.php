<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\components\View;
use humhub\helpers\Html;
use humhub\helpers\MailStyleHelper;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\components\MessageFormat;
use humhub\modules\notification\components\NotificationPrivacy;
use humhub\modules\notification\services\NotificationBlockRenderer;
use humhub\modules\notification\targets\DeliveryBatch;
use humhub\modules\space\models\Space;
use humhub\widgets\mails\MailButton;
use humhub\widgets\mails\MailButtonList;
use humhub\widgets\mails\MailHeadline;
use yii\helpers\Url;

/**
 * The notification mail of a {@see DeliveryBatch}, inside the global mail layout.
 *
 * One notification: its sentence and its blocks ({@see DeliveryBatch::getBlocks()}, rendered by
 * the {@see NotificationBlockRenderer}), buttons included. Several: a headline, the sentences and
 * a "View" link each - those without a space first, the others under the heading of their space -
 * and a button to the overview.
 *
 * The sentences and blocks come from the batch, which follows the {@see NotificationPrivacy}.
 * Without content there are no Space headings; minimal, several notifications are a line per
 * category with their number instead of the sentences.
 */

/* @var View $this */
/* @var DeliveryBatch $batch */

// Space names are no content of the notification, but may tell too much: shown with full details only
$spaceOf = static fn(BaseNotification $notification): ?Space => $batch->privacy === NotificationPrivacy::Full ? $notification->getSpace() : null;

$textStyle = 'font-size: 14px; line-height: 22px; font-family: ' . MailStyleHelper::getFontFamily()
    . '; color: ' . MailStyleHelper::getTextColorMain() . '; font-weight: 300; text-align: left;';
$linkStyle = 'text-decoration: none; color: ' . MailStyleHelper::getLinkColor() . '; font-weight: bold;';
?>
<!-- START NOTIFICATION -->
<tr>
    <td align="center" valign="top" class="fix-box">

        <!-- start container width 600px -->
        <table width="600" align="center" border="0" cellspacing="0" cellpadding="0" class="container"
               style="background-color: <?= MailStyleHelper::getBackgroundColorMain() ?>; border-radius: 0 0 4px 4px">
            <tr>
                <td valign="top">

                    <!-- start container width 560px -->
                    <table width="560" align="center" border="0" cellspacing="0" cellpadding="0" class="full-width"
                           style="background-color: <?= MailStyleHelper::getBackgroundColorMain() ?>">

                        <?php if ($batch->isSingle()): ?>
                            <?php
                            $notification = $batch->first();
                            $renderer = new NotificationBlockRenderer($notification);
                            ?>
                            <tr>
                                <td valign="top" align="left" style="<?= $textStyle ?>">
                                    <?= $batch->getSentence($notification, MessageFormat::Html) ?>
                                </td>
                            </tr>
                            <tr>
                                <td height="15"></td>
                            </tr>

                            <?php foreach ($renderer->renderMailHtml($batch->getBlocks($notification)) as $part): ?>
                                <tr>
                                    <td valign="top" align="left" style="<?= $textStyle ?>">
                                        <?= $part ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td height="15"></td>
                                </tr>
                            <?php endforeach ?>
                        <?php else: ?>
                            <?php
                            // Those without a space first, then per space in the order of their first notification
                            $sections = ['' => ['space' => null, 'notifications' => []]];
                            foreach ($batch->notifications as $notification) {
                                $space = $spaceOf($notification);
                                $key = $space instanceof \humhub\modules\space\models\Space ? (string)$space->id : '';
                                $sections[$key] ??= ['space' => $space, 'notifications' => []];
                                $sections[$key]['notifications'][] = $notification;
                            }
                            $sections = array_filter($sections, static fn(array $section): bool => $section['notifications'] !== []);
                            ?>
                            <tr>
                                <td valign="top">
                                    <?= MailHeadline::widget(['text' => Html::encode($batch->getSubject())]) ?>
                                </td>
                            </tr>

                            <?php if ($batch->privacy === NotificationPrivacy::Minimal): ?>
                                <?php foreach ($batch->getCategorySummary() as $line): ?>
                                    <tr>
                                        <td valign="top" align="left" style="<?= $textStyle ?>">
                                            <?= Html::encode($line) ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td height="10"></td>
                                    </tr>
                                <?php endforeach ?>
                                <tr>
                                    <td height="10"></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($sections as $section): ?>
                                    <?php if ($section['space'] !== null): ?>
                                        <tr>
                                            <td valign="top">
                                                <?= MailHeadline::widget([
                                                    'text' => Html::encode($section['space']->displayName),
                                                    'level' => 2,
                                                ]) ?>
                                            </td>
                                        </tr>
                                    <?php endif ?>
                                    <?php foreach ($section['notifications'] as $notification): ?>
                                        <tr>
                                            <td valign="top" align="left" style="<?= $textStyle ?>">
                                                <?= $batch->getSentence($notification, MessageFormat::Html) ?>
                                                - <a href="<?= Html::encode($notification->getEntryUrl()) ?>"
                                                     style="<?= $linkStyle ?>"><?= Yii::t('NotificationModule.base', 'View') ?></a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td height="10"></td>
                                        </tr>
                                    <?php endforeach ?>
                                    <tr>
                                        <td height="10"></td>
                                    </tr>
                                <?php endforeach ?>
                            <?php endif ?>

                            <tr>
                                <td valign="top">
                                    <?= MailButtonList::widget(['buttons' => [
                                        MailButton::widget([
                                            'url' => Html::encode(Url::to(['/notification/overview'], true)),
                                            'text' => Yii::t('NotificationModule.base', 'Open notifications'),
                                        ]),
                                    ]]) ?>
                                </td>
                            </tr>
                            <tr>
                                <td height="15"></td>
                            </tr>
                        <?php endif ?>

                    </table>
                    <!-- end container width 560px -->
                </td>
            </tr>
        </table>
        <!-- end container width 600px -->
    </td>
</tr>
<!-- END NOTIFICATION -->
