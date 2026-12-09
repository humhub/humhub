<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2021 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\marketplace\widgets;

use humhub\components\Widget;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\marketplace\models\Module;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\bootstrap\Link;
use Yii;

/**
 * ModuleInstalledActionButtons shows actions for module
 *
 * @since 1.15
 * @author Luke
 */
class ModuleInstalledActionButtons extends Widget
{
    /**
     * @var Module
     */
    public $module;

    /**
     * @var string Template for buttons
     */
    public $template = '<div class="card-footer text-end">{buttons}</div>';

    /**
     * @inheritdoc
     */
    public function run()
    {
        $html = '';

        if ($this->module->getIsEnabled()) {
            $configUrl = Yii::$app->user->can(ManageSettings::class) ? $this->module->getConfigUrl() : '';
            if ($configUrl !== '') {
                $html .= Link::to(Yii::t('MarketplaceModule.base', 'Configure'), $configUrl)
                    ->cssClass('btn btn-sm btn-accent');
            }
            $html .= Button::accent(Yii::t('MarketplaceModule.base', 'Enabled'))
                ->link(['/admin/module/list'])
                ->icon('check')
                ->outline()
                ->sm();
        } else {
            $html .= Button::accent(Yii::t('MarketplaceModule.base', 'Enable'))
                ->link(['/admin/module/list'])
                ->sm();
        }

        if (trim($html) === '') {
            return '';
        }

        return str_replace('{buttons}', $html, $this->template);
    }

}
