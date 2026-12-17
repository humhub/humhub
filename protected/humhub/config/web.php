<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

$config = [
    'id' => 'humhub',
    'bootstrap' => ['humhub\components\bootstrap\LanguageSelector'],
    'defaultRoute' => '/home',
    'layoutPath' => '@humhub/views/layouts',
    'components' => [
        'assetManager' => [
            'bundles' => [
                // Override obsolete @bower packages to @npm
                'yii\web\JqueryAsset' => [
                    'sourcePath' => '@npm/jquery/dist',
                    'publishOptions' => [
                        'only' => [
                            'jquery.js',
                        ],
                    ],
                ],
                'yii\jui\JuiAsset' => [
                    'sourcePath' => '@npm/jquery-ui/dist',
                    'publishOptions' => [
                        'only' => [
                            'jquery-ui.js',
                            'themes/smoothness/*',
                            'themes/smoothness/images/*',
                        ],
                    ],
                ],
                'yii\jui\DatePickerLanguageAsset' => [
                    'sourcePath' => '@npm/jquery-ui',
                    // Must stay identical to humhub\assets\JqueryWidgetAsset::$publishOptions,
                    // both bundles publish the same source path.
                    'publishOptions' => [
                        'only' => [
                            'ui/widget.js',
                            'ui/i18n/*',
                        ],
                    ],
                ],
            ],
        ],
        'request' => [
            'class' => \humhub\components\Request::class,
            'csrfCookie' => [
                'sameSite' => yii\web\Cookie::SAME_SITE_LAX,
            ],
        ],
        'response' => [
            'class' => \humhub\components\Response::class,
            // Sent with every response, unless the action set the header itself.
            // `Content-Security-Policy` is the exception: only HTML documents get one.
            // `{{ nonce }}` is replaced with the nonce of the current session and is what
            // enables nonce support; `{{ reportUri }}` with the URL violations are reported to.
            'defaultHeaders' => [
                'Strict-Transport-Security' => 'max-age=31536000',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'no-referrer-when-downgrade',
                'X-Permitted-Cross-Domain-Policies' => 'master-only',
                'X-Frame-Options' => 'sameorigin',
                'Content-Security-Policy' => "default-src *; connect-src  *; font-src 'self' data: https://* http://* *; frame-src https://* http://* *; img-src https://* http://* * data:; object-src 'self'; script-src {{ nonce }} 'self' https://* http://* * 'unsafe-inline' 'report-sample'; style-src * https://* http://* * 'unsafe-inline'; block-all-mixed-content;",
            ],
            'formatters' => [
                \yii\web\Response::FORMAT_JSON => [
                    'class' => \yii\web\JsonResponseFormatter::class,
                    // `<` and `>` of user input must not form tags where json is treated as html
                    'encodeOptions' => JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG,
                ],
            ],
        ],
        'captcha' => [
            'class' => \humhub\components\captcha\AltchaCaptcha::class,
            // 'class' => \humhub\components\captcha\YiiCaptcha::class,
        ],
        'user' => [
            'class' => \humhub\modules\user\components\User::class,
            'identityClass' => \humhub\modules\user\models\User::class,
            'enableAutoLogin' => true,
            'authTimeout' => 1400,
            'loginUrl' => ['/user/auth/login'],
            'identityCookie' => [
                'name' => '_identity',
                'sameSite' => yii\web\Cookie::SAME_SITE_LAX,
            ],
        ],
        'errorHandler' => [
            'errorAction' => '/error/index',
        ],
        'session' => [
            'class' => \humhub\modules\user\components\Session::class,
            'cookieParams' => [
                'httpOnly' => true,
                'sameSite' => yii\web\Cookie::SAME_SITE_LAX,
            ],
        ],
    ],
    'container' => [
        'definitions' => [
            \yii\web\Cookie::class => \humhub\libs\CookieBuilder::build(...),
            \yii\widgets\LinkPager::class => \humhub\widgets\bootstrap\LinkPager::class,
        ],
    ],
];

return $config;
