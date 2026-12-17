<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\widgets;

use humhub\components\Widget;
use humhub\modules\web\security\helpers\Security;
use Twig\Environment;
use Twig\Error\Error;
use Twig\Extension\SandboxExtension;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\SecurityPolicy;
use Yii;

/**
 * TrackingWidget adds statistic tracking code to all layouts
 *
 * @since 1.1
 * @author Luke
 */
class TrackingWidget extends Widget
{
    /**
     * @inheritdoc
     */
    public function run()
    {
        $trackingCode = Yii::$app->settings->get('trackingHtmlCode');

        if (!$trackingCode) {
            return '';
        }

        try {
            return static::renderTrackingCode($trackingCode);
        } catch (Error $e) {
            // An invalid tracking code must not break every page
            Yii::error('Could not render the tracking code: ' . $e->getMessage(), 'admin');
            return '';
        }
    }

    /**
     * Renders a tracking code in the sandbox
     *
     * @param string $trackingCode the Twig template of the tracking code
     * @return string the rendered tracking code
     * @throws Error if the template is invalid or uses a Twig feature the sandbox does not allow
     * @since 1.19.6
     */
    public static function renderTrackingCode(string $trackingCode): string
    {
        // Strict, so only the tests Twig always allows in a sandbox can be used, e.g. not "constant"
        $policy = new SecurityPolicy(['if'], ['escape']);
        $policy->setStrict(true);

        $twig = new Environment(new ArrayLoader(['trackingHtmlCode' => $trackingCode]));
        $twig->addExtension(new SandboxExtension($policy, true));

        return $twig->render('trackingHtmlCode', ['nonce' => Security::getNonce()]);
    }
}
