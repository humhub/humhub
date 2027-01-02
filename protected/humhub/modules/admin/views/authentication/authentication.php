<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\admin\assets\AdminUserAsset;
use humhub\modules\admin\models\forms\AuthenticationSettingsForm;
use humhub\modules\content\widgets\richtext\RichTextField;
use humhub\modules\user\models\User;
use humhub\modules\user\Module;
use humhub\widgets\form\ActiveForm;

/** @var View $this */
/** @var AuthenticationSettingsForm $model */

AdminUserAsset::register($this);

/** @var Module $userModule */
$userModule = Yii::$app->getModule('user');

?>

<?php $this->beginContent('@admin/views/authentication/_authenticationLayout.php') ?>
<?php $form = ActiveForm::begin(['id' => 'authentication-settings-form', 'acknowledge' => true]); ?>
    <?= $form->errorSummary($model) ?>
    <?= $form->field($model, 'allowGuestAccess')->checkbox() ?>
    <?= $form->field($model, 'internalAllowAnonymousRegistration')->checkbox() ?>
    <?= $form->field($model, 'internalUsersCanInviteByEmail')->checkbox() ?>
    <?= $form->field($model, 'internalUsersCanInviteByLink')->checkbox() ?>
    <?= $form->field($model, 'internalRequireApprovalAfterRegistration')->checkbox() ?>
    <?= $form->field($model, 'showRegistrationUserGroup')->checkbox() ?>
    <?= $form->field($model, 'blockUsers')->checkbox() ?>
    <?= $form->field($model, 'hideOnlineStatus')->checkbox() ?>
    <?= $form->field($model, 'allowUserTopics')->checkbox(['data' => ['action-change' => 'admin.space.restrictTopicCreation']]) ?>
    <?= $form->field($model, 'defaultUserIdleTimeoutSec')
        ->textInput(['readonly' => $userModule->settings->isFixed('auth.defaultUserIdleTimeoutSec')]) ?>
    <p class="text-body-secondary"><?= Yii::t('AdminModule.user', 'The default user idle timeout is used when user session is idle for a certain time. The user is automatically logged out after this time.') ?></p>
    <?= $form->field($model, 'sudoAdmin')->checkbox() ?>
    <?= $form->field($model, 'sudoIdleMinutes')->input('number', ['min' => 1]) ?>
    <p class="text-body-secondary"><?= Yii::t('AdminModule.user', 'Changing the e-mail address, username or password, deleting the account and creating an access token always ask for the password, unless the user confirmed it or signed in within this time.') ?></p>
    <?= $form->field($model, 'defaultUserProfileVisibility')->dropDownList(User::getVisibilityOptions(false), ['readonly' => (!Yii::$app->getModule('user')->settings->get('auth.allowGuestAccess'))]) ?>
    <p class="text-body-secondary"><?= Yii::t('AdminModule.user', 'Only applicable when limited access for non-authenticated users is enabled. Only affects new users.') ?></p>

    <?php if (Yii::$app->getModule('user')->settings->get('auth.needApproval')): ?>
        <?= $form->field($model, 'registrationSendMessageMailContent')->widget(RichTextField::class, ['exclude' => ['oembed', 'upload']]) ?>
        <?= $form->field($model, 'registrationApprovalMailContent')->widget(RichTextField::class, ['exclude' => ['oembed', 'upload']]) ?>
        <?= $form->field($model, 'registrationDenialMailContent')->widget(RichTextField::class, ['exclude' => ['oembed', 'upload']]) ?>
        <p class="text-body-secondary"><?= Yii::t('AdminModule.user', 'Do not change placeholders like {displayName} if you want them to be automatically filled by the system. To reset the email content fields with the system default, leave them empty.') ?></p>
    <?php endif; ?>

    <hr>
    <?= Html::submitButton(Yii::t('AdminModule.user', 'Save'), ['class' => 'btn btn-primary', 'data-ui-loader' => '']) ?>
<?php ActiveForm::end() ?>
<?php $this->endContent(); ?>
