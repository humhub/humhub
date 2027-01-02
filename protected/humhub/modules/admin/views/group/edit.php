<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\SpacePickerField;
use humhub\modules\user\models\forms\EditGroupForm;
use humhub\modules\user\widgets\GroupPicker;
use humhub\modules\user\widgets\UserPickerField;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\form\SortOrderField;
use yii\helpers\Url;

/** @var View $this */
/** @var bool $showDeleteButton */
/** @var EditGroupForm $group */
/** @var bool $canManage */
/** @var Space[] $defaultSpaces */
/** @var string[] $lockedDefaultSpaceGuids */
?>

<?php $this->beginContent('@admin/views/group/_manageLayout.php', ['group' => $group]) ?>
<?php $form = ActiveForm::begin(['acknowledge' => true, 'renderOnlySafeAttributes' => true]) ?>

<?= $form->field($group, 'name')->textInput(['readonly' => !$canManage]) ?>
<?= $form->field($group, 'description')->textarea(['rows' => 5, 'readonly' => !$canManage]) ?>
<?= $form->field($group, 'type')->dropDownList($group::getTypeOptions()) ?>
<?= $form->field($group, 'subgroups')->widget(GroupPicker::class, ['groupType' => $group::TYPE_NORMAL]) ?>
<?= $form->field($group, 'parent')->widget(GroupPicker::class, ['groupType' => $group::TYPE_SUBGROUP]) ?>

<?= $form->field($group, 'defaultSpaceGuid')->widget(SpacePickerField::class, [
    'selection' => $defaultSpaces,
    'maxSelection' => 1000,
    // Only spaces the user administers or owns, see EditGroupForm::canManageDefaultSpace()
    'url' => Yii::$app->user->can(ManageSpaces::class) ? null : Url::to(['/space/browse/search-json', 'user' => 'admin-owner']),
    'lockedItems' => $lockedDefaultSpaceGuids,
]) ?>
<?= $form->field($group, 'updateSpaceMemberships')->checkbox() ?>
<?php $url = ($group->isNewRecord) ? null : Url::to(['/admin/group/admin-user-search', 'id' => $group->id]) ?>
<?= $form->field($group, 'managerGuids')->widget(UserPickerField::class, [
    'selection' => $group->manager,
    'url' => $url,
    'disabled' => !$canManage,
]) ?>

<?= $form->field($group, 'notify_users')->checkbox() ?>
<?= $form->field($group, 'show_at_registration')->checkbox() ?>
<?= $form->field($group, 'show_at_directory')->checkbox() ?>
<?= $form->field($group, 'file_quota')->textInput(['type' => 'number', 'min' => 0]) ?>
<?= $form->field($group, 'sort_order')->widget(SortOrderField::class) ?>
<?= $form->field($group, 'is_default_group')->checkbox(['disabled' => (bool)$group->is_default_group]) ?>

<?= Button::save()->submit() ?>
<?php if ($group->canDelete()) : ?>
    <?= Button::danger(Yii::t('AdminModule.user', 'Delete'))
        ->link(['/admin/group/delete', 'id' => $group->id])
        ->options(['data-method' => 'POST'])
        ->confirm(
            Yii::t(
                'AdminModule.user',
                'Are you really sure? Users who are not assigned to another group are automatically assigned to the default group.'
            )
        ) ?>
<?php endif ?>

<?php ActiveForm::end() ?>
<?php $this->endContent() ?>

<?php if ($canManage) : ?>
    <script <?= Html::nonce() ?>>
        $(document).on('change', '#editgroupform-type', function () {
            const isParentGroup = this.value === '<?= EditGroupForm::TYPE_NORMAL?>';
            document.querySelector('.field-editgroupform-parent').classList.toggle('d-none', isParentGroup);
            document.querySelector('.field-editgroupform-subgroups').classList.toggle('d-none', !isParentGroup);
        });
    </script>
<?php endif ?>
