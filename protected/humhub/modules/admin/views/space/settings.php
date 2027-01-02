<?php

use humhub\components\View;
use humhub\modules\admin\assets\AdminSpaceAsset;
use humhub\modules\admin\models\forms\SpaceSettingsForm;
use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\SpacePickerField;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\ContentCard;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\form\SortOrderField;

/** @var View $this */
/** @var SpaceSettingsForm $model */
/** @var array $joinPolicyOptions */
/** @var array $visibilityOptions */
/** @var array $contentVisibilityOptions */
/** @var array $indexModuleSelection */

AdminSpaceAsset::register($this);

// With the private default visibility the two dependent fields are locked and show the value a private Space gets.
// Display only: a disabled field is not sent, the stored settings are kept. The stored value is shown again when
// the visibility is changed (humhub.admin.space.js).
$privateLock = fn(int $value, $storedValue): array => $model->isPrivateDefaultVisibility()
    ? ['disabled' => true, 'value' => $value, 'data' => ['unlocked-value' => (int)$storedValue]]
    : [];
?>

<?php ContentCard::begin([
    'title' => Yii::t('AdminModule.space', 'Settings'),
    'description' => Yii::t('AdminModule.space', 'Here you can define your default settings for new Spaces. These settings can be overwritten for each individual Space.'),
]) ?>
<?php $form = ActiveForm::begin(['id' => 'space-settings-form', 'acknowledge' => true]); ?>

<?= SpacePickerField::widget([
    'form' => $form,
    'model' => $model,
    'attribute' => 'defaultSpaceGuid',
    'selection' => $model->defaultSpaces,
]) ?>

<?= $form->field($model, 'defaultVisibility')->dropDownList($visibilityOptions, ['data' => ['action-change' => 'admin.space.changeDefaultVisibility']]) ?>

<?= $form->field($model, 'defaultJoinPolicy')->dropDownList($joinPolicyOptions, $privateLock(Space::JOIN_POLICY_NONE, $model->defaultJoinPolicy)) ?>

<?= $form->field($model, 'defaultContentVisibility')->dropDownList($contentVisibilityOptions, $privateLock(Content::VISIBILITY_PRIVATE, $model->defaultContentVisibility)) ?>

<?= $form->field($model, 'defaultIndexRoute')->dropDownList($indexModuleSelection) ?>

<?= $form->field($model, 'defaultIndexGuestRoute')->dropDownList($indexModuleSelection) ?>

<?= $form->field($model, 'defaultStreamSort')->dropDownList($model::defaultStreamSortOptions()) ?>

<?= $form->field($model, 'defaultHideMembers')->checkbox() ?>

<?= $form->field($model, 'defaultHideActivities')->checkbox() ?>

<?= $form->field($model, 'defaultHideAbout')->checkbox() ?>

<?= $form->field($model, 'defaultHideFollowers')->checkbox() ?>

<?= $form->field($model, 'defaultShowTopicSidebar')->checkbox() ?>

<?= $form->field($model, 'defaultTopicSidebarSortOrder')->widget(SortOrderField::class) ?>

<?= $form->field($model, 'allowSpaceTopics')->checkbox(['data' => ['action-change' => 'admin.space.restrictTopicCreation']]) ?>

<?= Button::primary(Yii::t('base', 'Save'))->submit(); ?>

<?php ActiveForm::end(); ?>
<?php ContentCard::end() ?>
