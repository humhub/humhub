<?php

use humhub\helpers\Html;
use humhub\modules\admin\controllers\ApprovalController;
use humhub\modules\admin\models\forms\ApproveUserForm;
use humhub\modules\admin\models\UserApprovalSearch;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\user\grid\DisplayNameColumn;
use humhub\modules\user\grid\ImageColumn;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\User;
use humhub\widgets\bootstrap\Badge;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\GridView;
use yii\data\ActiveDataProvider;
use yii\grid\ActionColumn;

/** @var $searchModel UserApprovalSearch */
/** @var $dataProvider ActiveDataProvider */
/** @var $availableProfileFields ProfileField[] */
/** @var $profileFieldsColumns ProfileField[] */

$columns = [
    [
        'header' => Html::checkbox('select-all'),
        'format' => 'raw',
        'value' => fn(User $model) => Html::checkbox('ids[]', false, ['id' => 'user-select-' . $model->id, 'value' => $model->id]),
    ],
    ['class' => ImageColumn::class],
    ['class' => DisplayNameColumn::class],
    'email',
];

if (Yii::$app->getModule('user')->settings->get('auth.showRegistrationUserGroup')) {
    $columns[] = [
        'label' => Yii::t('UserModule.base', 'Group'),
        'format' => 'raw',
        'value' => fn(User $model) => Badge::accent($model->getGroups()->one()?->name)
            ->cssClass('text-wrap')
            ->tooltip($model->originator
                ? Yii::t('UserModule.base', 'Invited by {userName}', ['userName' => $model->originator->username])
                : null),
    ];
} else {
    $columns[] = 'originator.username';
}
foreach ($profileFieldsColumns as $profileField) {
    $columns[] = [
        'attribute' => 'profile.' . $profileField->internal_name,
        'value' => fn(User $model) => $profileField->getUserValue($model),
    ];
}
$columns[] = [
    'label' => Yii::t('UserModule.base', 'Created at'),
    'attribute' => 'created_at',
    'format' => 'raw',
    'contentOptions' => ['class' => 'text-nowrap'],
    'value' => fn(User $model) => Html::tag('span', Yii::$app->formatter->asDate($model->created_at, 'short'), [
        'data-bs-title' => Yii::$app->formatter->asDatetime($model->created_at),
        'data-bs-toggle' => 'tooltip',
    ]),
];
$columns[] = [
    'class' => ActionColumn::class,
    'template' => '
        <div class="d-grid d-md-flex justify-content-end gap-1" style="grid-template-columns: repeat(2, 1fr);">
            {view} {sendMessage} {update} {delete}
        </div>', // On mobile, display buttons as a grid (2 buttons on each line)
    'buttons' => [
        'view' => fn($url, $model) => Yii::$app->user->can(ManageUsers::class)
            ? Button::light()
                ->link(['/admin/user/edit', 'id' => $model->id])
                ->icon('edit')
                ->sm()
                ->tooltip(Yii::t('AdminModule.user', 'Edit'))
            : '',
        'sendMessage' => function ($url, $model) {
            $nbMsgSent = ApproveUserForm::getNumberMessageSent($model->id);
            return Button::primary($nbMsgSent ?: null)
                ->link(['send-message', 'id' => $model->id])
                ->icon('paper-plane')
                ->sm()
                ->tooltip(
                    Yii::t('AdminModule.user', 'Send a message') .
                    ($nbMsgSent ? ' (' . Yii::t('AdminModule.user', '{nbMsgSent} already sent', ['nbMsgSent' => $nbMsgSent]) . ')' : '')
                );
        },
        'update' => fn($url, $model) => Button::success()
            ->link(['approve', 'id' => $model->id])
            ->icon('check')
            ->sm()
            ->tooltip(Yii::t('AdminModule.user', 'Approve')),
        'delete' => fn($url, $model) => Button::danger()
            ->link(['decline', 'id' => $model->id])
            ->icon('times')
            ->sm()
            ->tooltip(Yii::t('AdminModule.user', 'Decline')),
    ],
];
?>

<div class="panel-body">

    <div class="dropdown float-end">
        <?php if (!empty($availableProfileFields)): ?>
            <?= Button::light()
                ->icon('cog')
                ->loader(false)
                ->options([
                    'aria-label' => Yii::t('AdminModule.user', 'Select the profile fields you want to add as columns'),
                    'data-bs-toggle' => 'dropdown',
                ]) ?>
        <?php endif; ?>

        <?= Html::beginForm('#', 'post', [
            'id' => 'screen-options',
            'class' => 'dropdown-menu',
        ]) ?>
        <div>
            <h6 class="dropdown-header">
            <strong><?= Yii::t('AdminModule.user', 'Select the profile fields you want to add as columns') ?></strong>
            </h6>
        </div>
        <div><hr class="dropdown-divider"></div>
        <div style="padding: 0 15px;">
            <?php foreach ($availableProfileFields as $field): ?>
                <?= Html::checkbox('screenProfileFieldsId[]', array_key_exists($field->id, $profileFieldsColumns), ['id' => 'profile-select-' . $field->id, 'value' => $field->id, 'label' => Html::encode(Yii::t($field->getTranslationCategory(), $field->title))]) ?><br>
            <?php endforeach; ?>
            <br>
            <?= Html::saveButton(Yii::t('AdminModule.user', 'Apply')) ?>
        </div>
        <?= Html::endForm() ?>
    </div>

    <h4><?= Yii::t('AdminModule.user', 'Pending user approvals') ?></h4>

    <div class="text-body-secondary">
        <?= Yii::t('AdminModule.user', 'The following list contains all registered users awaiting an approval.') ?>
    </div>

    <?= Html::beginForm(['bulk-actions'], 'post', ['id' => 'admin-approval-form']) ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns' => $columns,
    ]) ?>

    <br>
    <?= Html::button(Yii::t('AdminModule.user', 'Email all selected'), [
        'class' => 'btn btn-primary btn-sm bulk-actions-button bulk-actions-button-email',
        'data-confirm' => Yii::t('AdminModule.user', 'Are you really sure? The selected users will be notified by e-mail.'),
    ]) ?>
    <?= Html::button(Yii::t('AdminModule.user', 'Approve all selected'), [
        'class' => 'btn btn-success btn-sm bulk-actions-button bulk-actions-button-approve',
        'data-confirm' => Yii::t('AdminModule.user', 'Are you really sure? The selected users will be approved and notified by e-mail.'),
    ]) ?>
    <?= Html::button(Yii::t('AdminModule.user', 'Decline all selected'), [
        'class' => 'btn btn-danger btn-sm bulk-actions-button bulk-actions-button-decline',
        'data-confirm' => Yii::t('AdminModule.user', 'Are you really sure? The selected users will be deleted and notified by e-mail.'),
    ]) ?>

    <?= Html::endForm() ?>
</div>

<script <?= Html::nonce() ?>>
    $(function () {

        $('.bulk-actions-button-email').on('click', function () {
            $('#admin-approval-form').find("input[name='action']").remove();
            $('#admin-approval-form').append('<input type="hidden" name="action" value="<?= ApprovalController::ACTION_SEND_MESSAGE ?>" />');
            //$('#admin-approval-form').submit();
        });
        $('.bulk-actions-button-approve').on('click', function () {
            $('#admin-approval-form').find("input[name='action']").remove();
            $('#admin-approval-form').append('<input type="hidden" name="action" value="<?= ApprovalController::ACTION_APPROVE ?>" />');
            //$('#admin-approval-form').submit();
        });
        $('.bulk-actions-button-decline').on('click', function () {
            $('#admin-approval-form').find("input[name='action']").remove();
            $('#admin-approval-form').append('<input type="hidden" name="action" value="<?= ApprovalController::ACTION_DECLINE ?>" />');
            //$('#admin-approval-form').submit();
        });

        const selectAllCheckbox = $('#admin-approval-form input[name="select-all"]');
        const usersCheckbox = $('#admin-approval-form input[name="ids[]"]');
        const bulkActionsButtons = $('.bulk-actions-button');

        // Enable bulk buttons only when at least one user is selected
        const updateButtonState = function () {
            bulkActionsButtons.attr('disabled', 'disabled');
            usersCheckbox.each(function () {
                if ($(this).is(":checked")) {
                    bulkActionsButtons.removeAttr('disabled');
                }
            });
        }

        updateButtonState();
        usersCheckbox.on('change', function () {
            updateButtonState();
        })

        // Check or uncheck all users with the header checkbox
        selectAllCheckbox.on('change', function () {
            usersCheckbox.prop('checked', $(this).is(":checked"));
            updateButtonState();
        })
    });
</script>
