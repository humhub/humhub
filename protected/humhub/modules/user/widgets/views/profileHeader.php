<?php

use humhub\components\View;
use humhub\modules\content\widgets\ContainerProfileHeader;

/** @var View $this */
/** @var \humhub\modules\user\models\User $user */

?>

<?= ContainerProfileHeader::widget(['container' => $user]) ?>
