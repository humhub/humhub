<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\oauth\components\ScopeRegistry;
use humhub\modules\oauth\models\forms\ClientForm;
use humhub\modules\oauth\Module;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\form\MultiSelect;

/* @var View $this */
/* @var ClientForm $model */

$client = $model->client;
$action = $client->isNewRecord ? ['/oauth/admin/client'] : ['/oauth/admin/client', 'id' => $client->id];
?>
<?php $this->beginContent('@admin/views/authentication/_authenticationLayout.php') ?>
<?= $this->render('_tabs') ?>
<h3 class="card-title">
    <?= $client->isNewRecord
        ? Yii::t('OauthModule.base', 'Add client')
        : Yii::t('OauthModule.base', 'Edit client “{name}”', ['name' => Html::encode($client->name)]) ?>
</h3>

<?php if (!$client->isNewRecord): ?>
    <?= $this->render('@oauth/views/common/_credential', [
        'hint' => Yii::t('OauthModule.base', 'Apps that sign in with OpenID Connect need the client ID and the discovery URL.'),
        'fields' => [
            ['id' => 'oauth-client-id', 'label' => Yii::t('OauthModule.base', 'Client ID'), 'value' => $client->client_id, 'copy' => true],
            ['id' => 'oauth-discovery-url', 'label' => Yii::t('OauthModule.base', 'Discovery URL'), 'value' => Module::instance()->getDiscoveryUrl(), 'copy' => true],
        ],
        'copied' => Yii::t('OauthModule.base', 'Copied to your clipboard.'),
    ]) ?>
<?php endif ?>

<?php $form = ActiveForm::begin(['action' => $action, 'id' => 'oauth-client-form']) ?>
<?= $form->errorSummary($model) ?>

<?= $form->field($model, 'name')->textInput(['maxlength' => 100]) ?>
<?= $form->field($model, 'description')->textarea(['rows' => 2, 'maxlength' => 1000]) ?>
<?= $form->field($model, 'redirectUris')->textarea(['rows' => 3, 'class' => 'form-control font-monospace'])
    ->hint(Yii::t('OauthModule.base', 'https:// URIs, loopback URIs such as http://127.0.0.1/callback (any port) or, for public clients, a reverse-domain scheme such as com.example.app:/callback.')) ?>
<?= $form->field($model, 'postLogoutRedirectUris')->textarea(['rows' => 2, 'class' => 'form-control font-monospace'])
    ->hint(Yii::t('OauthModule.base', 'Optional. Where the app may send the user after signing them out of {name}.', ['name' => Html::encode(Yii::$app->name)])) ?>
<?= $form->field($model, 'confidential')->checkbox() ?>
<?php if ($model->hasLockedFullAccess()): ?>
    <div class="mb-3">
        <label class="form-label"><?= Html::encode($model->getAttributeLabel('scopes')) ?></label>
        <p><?= Html::encode(ScopeRegistry::get(ScopeRegistry::FULL)->label) ?></p>
        <div class="form-text"><?= Yii::t('OauthModule.base', 'Set by a system administrator.') ?></div>
    </div>
<?php else: ?>
    <?= $form->field($model, 'scopes')->checkboxList($model->getScopeOptions()) ?>
    <?= $this->render('@oauth/views/common/_full-scope', [
        'listId' => Html::getInputId($model, 'scopes'),
        'scopeOptions' => $model->getScopeOptions(),
    ]) ?>
<?php endif ?>
<?= $form->field($model, 'restrictToGroups')->checkbox()
    ->hint(Yii::t('OauthModule.base', 'Members of their subgroups included. Other users cannot sign in to it. Removing a user from the groups ends their access with the next request of the client.')) ?>
<?= $form->field($model, 'groupIds')->widget(MultiSelect::class, [
    'items' => $model->getGroupOptions(),
    'placeholder' => Yii::t('OauthModule.base', 'Select groups'),
    'placeholderMore' => '',
]) ?>
<?php if ($model->canSetPrivileged()): ?>
    <?= $form->field($model, 'skipConsent')->checkbox() ?>
<?php endif ?>
<?= $form->field($model, 'isActive')->checkbox() ?>

<?= Button::save()->submit() ?>
<?= Button::light(Yii::t('base', 'Cancel'))->link(['/oauth/admin/clients']) ?>
<?php ActiveForm::end() ?>

<?php if ($client->isConfidential()): ?>
    <hr>
    <h3 class="card-title"><?= Yii::t('OauthModule.base', 'Client secret') ?></h3>
    <p>
        <?= Yii::t('OauthModule.base', 'A new secret replaces the current one immediately. The client has to be updated with it.') ?>
    </p>

    <?= Button::danger(Yii::t('OauthModule.base', 'Regenerate secret'))
        ->link(['/oauth/admin/regenerate-secret', 'id' => $client->id])
        ->options(['data-method' => 'POST'])
        ->confirm(
            Yii::t('OauthModule.base', 'Regenerate the secret?'),
            Yii::t('OauthModule.base', 'The current secret stops working immediately.'),
        ) ?>
<?php endif ?>
<?php $this->endContent() ?>
