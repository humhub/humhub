<?php

use humhub\components\View;
use humhub\modules\user\models\Group;
use humhub\modules\user\widgets\PermissionGridEditor;

/** @var View $this */
/** @var Group $group */

?>
<?php $this->beginContent('@admin/views/group/_manageLayout.php', ['group' => $group]) ?>
<?= PermissionGridEditor::widget(['permissionManager' => Yii::$app->user->permissionManager, 'groupId' => $group->id, 'hideFixedPermissions' => false]); ?>
<?php $this->endContent(); ?>
