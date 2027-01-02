<?php

use humhub\modules\space\models\Space;
use humhub\widgets\modal\ModalButton;

/** @var Space $space */

?>

<?= ModalButton::primary(Yii::t('SpaceModule.base', 'Invite'))
    ->load($space->createUrl('/space/membership/invite'))->icon('invite') ?>
