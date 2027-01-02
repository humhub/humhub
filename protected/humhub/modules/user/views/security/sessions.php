<?php

use humhub\components\View;
use humhub\modules\user\widgets\security\SecuritySessionSections;

/** @var View $this */

?>
<?php $this->beginContent('@user/views/security/_layout.php') ?>
<?= SecuritySessionSections::widget() ?>
<?php $this->endContent() ?>
