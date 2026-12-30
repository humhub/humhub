<?php

use humhub\components\View;
use humhub\modules\admin\widgets\PendingRegistrationTable;
use humhub\widgets\ContentCard;

/** @var View $this */

// The table island is a content card of its own
ContentCard::markRendered($this);
?>
<?= PendingRegistrationTable::widget() ?>
