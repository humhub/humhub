<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\helpers\MailStyleHelper;
use humhub\modules\content\interfaces\ContentOwner;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;

/** @var User $originator */
/** @var User $receiver */
/** @var string|ContentOwner $comment */
/** @var string $date */
/** @var Space|null $space */

?>
<table width="100%" style="background-color:<?= MailStyleHelper::getBackgroundColorSecondary() ?>;border-radius:4px" border="0" cellspacing="0" cellpadding="0" align="left">
    <tr>
        <td height="10"></td>
    </tr>
    <tr>
        <td style="padding:0 10px;">
            <?= humhub\widgets\mails\MailContentEntry::widget([
                'originator' => $originator,
                'receiver' => $receiver,
                'content' => $comment,
                'date' => $date,
                'space' => $space,
                'isComment' => true
            ]); ?>
        </td>
    </tr>
    <tr>
        <td height="10"></td>
    </tr>
</table>
