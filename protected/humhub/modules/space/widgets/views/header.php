<?php

use humhub\components\View;
use humhub\modules\content\widgets\ContainerProfileHeader;
use humhub\modules\space\models\Space;

/** @var View $this */
/** @var Space $space */


?>

<?= ContainerProfileHeader::widget(['container' => $space]) ?>
