<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

use humhub\components\View;

/** @var \humhub\components\View $this */
/** @var string $pickerClass */
/** @var array $pickerOptions */
/** @var array $options */

?>
<?= call_user_func($pickerClass . '::widget', $pickerOptions) ?>
