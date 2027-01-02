<?php
/** @var \humhub\modules\user\models\User $originator */
/** @var \humhub\modules\space\models\Space $space */
/** @var string $registrationUrl */
?>
<?php echo Yii::t('UserModule.invite', '{username} invited you to join "{space}" on {name}.', ['username' => $originator->displayName, 'space' => $space->name, 'name' => Yii::$app->name]); ?>


<?php echo Yii::t('UserModule.invite', 'Click here to create an account:'); ?>

<?php echo $registrationUrl; ?>
