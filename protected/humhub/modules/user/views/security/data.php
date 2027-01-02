<?php

use humhub\components\View;
use humhub\modules\user\widgets\security\SecurityDataSections;

/** @var View $this */

?>
<?php $this->beginContent('@user/views/security/_layout.php') ?>
<?= SecurityDataSections::widget() ?>
<?php $this->endContent() ?>
