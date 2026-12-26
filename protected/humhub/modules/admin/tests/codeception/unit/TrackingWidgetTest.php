<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace tests\codeception\unit\modules\admin;

use humhub\helpers\Html;
use humhub\modules\admin\models\forms\StatisticSettingsForm;
use humhub\modules\admin\widgets\TrackingWidget;
use humhub\tests\codeception\_support\AutoloadProbe;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class TrackingWidgetTest extends HumHubDbTestCase
{
    public function testRenderTrackingCode(): void
    {
        Yii::$app->settings->set('trackingHtmlCode', '<script nonce="{{ nonce }}">var tracked = 1;</script>');

        $this->assertEquals(
            '<script nonce="' . Html::getNonce() . '">var tracked = 1;</script>',
            TrackingWidget::widget(),
        );
    }

    public function testInvalidTrackingCodeRendersNothing(): void
    {
        // The "constant" test would load the class of a class constant through the autoloader
        $class = AutoloadProbe::class;
        $this->assertFalse(class_exists($class, false), 'Precondition: the class is not loaded yet');

        // Backslashes are escaped in a Twig string
        foreach (['{% if 1 is constant(\'' . addslashes($class) . '::X\') %}x{% endif %}', '{{ nonce|raw }}', '{% if %}'] as $code) {
            Yii::$app->settings->set('trackingHtmlCode', $code);
            $this->assertSame('', TrackingWidget::widget(), $code);
        }

        $this->assertFalse(class_exists($class, false), 'The class of the constant was loaded');
    }

    public function testInvalidTrackingCodeIsNotSaved(): void
    {
        $form = new StatisticSettingsForm();
        $form->trackingHtmlCode = '{% if 1 is constant(\'PHP_INT_SIZE\') %}x{% endif %}';
        $this->assertFalse($form->validate());
        $this->assertTrue($form->hasErrors('trackingHtmlCode'));

        $form->trackingHtmlCode = '<script nonce="{{ nonce }}"></script>';
        $this->assertTrue($form->validate());
    }
}
