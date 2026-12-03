<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components;

use humhub\assets\AppAsset;
use humhub\assets\CoreBundleAsset;
use humhub\components\assets\AssetBundle;
use humhub\helpers\Html;
use humhub\helpers\ThemeHelper;
use humhub\services\PwaService;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\CoreJsConfig;
use humhub\widgets\LayoutAddons;
use Yii;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;

/**
 * Class View
 *
 * @property Theme $theme the Theme component
 * @property ViewMeta $meta The View Meta Service
 * @property-write mixed $viewContext
 * @property-read string $sidebar
 * @property-read string $pageTitle
 *
 * @inheritdoc
 */
class View extends \yii\web\View
{
    /**
     * the id of the sidebar block
     */
    public const BLOCK_SIDEBAR = 'sidebar';

    /**
     * @var string page title
     * @see View::setPageTitle
     */
    private $_pageTitle;

    /**
     * @var array Contains javascript configurations, which will be appended to the view.
     * @see View::endBody
     */
    private $jsConfig = [];

    /**
     * @var array contains static core style and script assets which should be pre-loaded as `<link rel="preload">` element.
     */
    protected static $preload = [
        'theme.css',
    ];

    /**
     * @var array contains already pre-loaded asset urls.
     */
    private static $preloaded = [];

    /**
     * The cascade layer for the CSS of modules, between the core and the theme (see [[ThemeHelper::CSS_LAYERS]]).
     * An asset bundle opts in with `public $cssOptions = ['layer' => 'modules'];`, see [[registerCssFile()]].
     *
     * @since 1.20
     */
    public const MODULES_CSS_LAYER = 'modules';

    /**
     * A viewContext is a simple string value which usually is set by a controller to define the context of a resulting view.
     * If a viewContext is set, it will be sent to the client in case of pjax and full page loads. The HumHub Client API
     * will then use the viewContext in all ajax (non pjax) requests as HTTP request header `HUMHUB-VIEW-CONTEXT`
     * until the next pjax or full page load.
     *
     * The viewContext is usually used to influence the view, e.g. a viewContext 'modal' indicates that the resulting view
     * will be contained in a modal, a 'dashboard' context will indicate that the ajax request was sent from the dashboard.
     *
     * A controller usually sets the viewContext within the init function e.g.:
     *
     * ```php
     * public function init()
     * {
     *   parent::init();
     *   $this->view->setViewContext('dashboard');
     * }
     * ```
     *
     * Note: This variable won't contain the value of the request header but is only used to set the client viewContext.
     * Use `Yii::$app->request->getViewContext()` to determine the active viewContext of a request.
     *
     * @var string defines a view context used in ajax requests
     * @since 1.7
     */
    private static $viewContext;


    private $_viewMeta;


    /**
     * @return ViewMeta
     */
    public function getMeta()
    {
        if ($this->_viewMeta === null) {
            $this->_viewMeta = new ViewMeta(['view' => $this]);
        }

        return $this->_viewMeta;
    }


    /**
     * Sets current page title
     *
     * @param string $title
     * @param bool $prepend
     */
    public function setPageTitle($title, $prepend = false)
    {
        $this->_pageTitle = ($prepend) ? $title . ' - ' . $this->_pageTitle : $title;
    }

    /**
     * Returns current page title
     *
     * @return string the page title
     */
    public function getPageTitle(): string
    {
        return ($this->_pageTitle ? $this->_pageTitle . ' - ' : '') . Yii::$app->name;
    }


    /**
     * Registers the javascript module configuration for one or multiple modules.
     *
     * ```javascript
     * $this->registerJsConfig('moduleId', [
     *     'someKey' => 'someValue'
     * ]);
     *
     * // or
     *
     * $this->registerJsConfig([
     *      'module1' => [
     *         'someKey' => 'someValue'
     *      ],
     *      'module2' => [
     *          'someKey' => 'anotherValue';
     *      ]
     * ]);
     * ```
     * @param $module
     * @param null $params
     */
    public function registerJsConfig($module, $params = null)
    {
        if (is_array($module)) {
            foreach ($module as $moduleId => $value) {
                $this->registerJsConfig($moduleId, $value);
            }
            return;
        }

        if (isset($this->jsConfig[$module])) {
            $this->jsConfig[$module] = ArrayHelper::merge($this->jsConfig[$module], $params);
        } else {
            $this->jsConfig[$module] = $params;
        }
    }

    /**
     * Renders a string as Ajax including assets.
     *
     * @param string $content
     * @return string Rendered content
     */
    public function renderAjaxContent($content)
    {
        ob_start();
        ob_implicit_flush(false);

        $this->beginPage();
        $this->head();
        $this->beginBody();
        echo $content;
        $this->endBody();
        $this->endPage(true);

        return ob_get_clean();
    }

    /**
     * Renders a string as Ajax including assets without end page so it can be called several times.
     *
     * @param string $content
     * @return string Rendered content
     */
    public function renderAjaxPartial(string $content): string
    {
        ob_start();
        ob_implicit_flush(false);

        $this->beginPage();
        $this->head();
        $this->beginBody();
        echo $content;
        $this->endBody();
        $this->renderEndPage();

        return ob_get_clean();
    }

    /**
     * Render of ending page with all attached assets.
     * This method doesn't mark a page is ended in order to allow to call it several times.
     */
    private function renderEndPage()
    {
        $this->trigger(self::EVENT_END_PAGE);

        $content = ob_get_clean();

        echo strtr($content, [
            self::PH_HEAD => $this->renderHeadHtml(),
            self::PH_BODY_BEGIN => $this->renderBodyBeginHtml(),
            self::PH_BODY_END => $this->renderBodyEndHtml(true),
        ]);

        $this->clear();
    }

    /**
     * @inheritdoc
     */
    public function renderAjax($view, $params = [], $context = null)
    {
        $viewFile = $this->findViewFile($view, $context);

        ob_start();
        ob_implicit_flush(false);

        $this->beginPage();
        $this->head();
        $this->beginBody();
        echo $this->renderFile($viewFile, $params, $context);
        $this->endBody();
        $this->endPage(true);

        return ob_get_clean();
    }

    /**
     * @inheritDoc
     */
    public function registerAssetBundle($name, $position = null)
    {
        $isNew = !isset($this->assetBundles[$name]);

        $bundle = parent::registerAssetBundle($name, $position);

        if ($bundle instanceof AssetBundle) {
            if (!empty($bundle->preload)) {
                static::$preload = ArrayHelper::merge(static::$preload, $bundle->preload);
            }

            if ($isNew) {
                $bundle->afterRegister($this);
            }
        }

        return $bundle;
    }

    protected function registerAssetFiles($name)
    {
        if (Yii::$app->request->isAjax
            && (in_array($name, AppAsset::STATIC_DEPENDS)
                || in_array($name, CoreBundleAsset::STATIC_DEPENDS)
                || in_array($name, [AppAsset::BUNDLE_NAME, CoreBundleAsset::BUNDLE_NAME]))) {
            return;
        }

        return parent::registerAssetFiles($name);
    }

    /**
     * @inheritdoc
     */
    protected function renderBodyBeginHtml()
    {
        $lines = [];

        if (!Yii::$app->request->isAjax) {
            // The skip links (docs/ui/keyboard.md, "Reaching everything"); `_base.scss` hides one whose target the
            // page lacks, `ui.focus` takes its `href` then. The content is the column beside the page's own menu
            // (space, profile, account, admin) when there is one, else the main area, so only one of the first
            // two shows
            $skipLinks = [
                '#layout-content-column' => Yii::t('base', 'Skip to main content'),
                '#main-content' => Yii::t('base', 'Skip to main content'),
                '#topbar-second' => Yii::t('base', 'Skip to navigation'),
                '#layout-sidebar' => Yii::t('base', 'Skip to sidebar'),
            ];
            foreach ($skipLinks as $target => $label) {
                $lines[] = Button::primary($label)
                    ->link($target)
                    ->options(['data-skip-target' => $target])
                    ->cssClass('skip-link visually-hidden-focusable position-absolute start-50 translate-middle-x')
                    ->style('z-index:100000')
                    ->sm()
                    ->loader(false);
            }
        }

        if (!empty($this->js[self::POS_BEGIN])) {
            $lines[] = Html::script(implode("\n", $this->js[self::POS_BEGIN]));
        }

        $this->js[self::POS_BEGIN] = null;

        return parent::renderBodyBeginHtml() . (empty($lines) ? '' : implode("\n", $lines));
    }

    /**
     * @inheritdoc
     */
    protected function renderBodyEndHtml($ajaxMode)
    {
        $lines = [];

        if (!empty($this->jsFiles[self::POS_END])) {
            $lines[] = implode("\n", $this->jsFiles[self::POS_END]);
        }

        if ($ajaxMode) {
            $scripts = [];
            if (!empty($this->js[self::POS_END])) {
                $scripts[] = implode("\n", $this->js[self::POS_END]);
            }
            if (!empty($this->js[self::POS_READY])) {
                $scripts[] = implode("\n", $this->js[self::POS_READY]);
            }
            if (!empty($this->js[self::POS_LOAD])) {
                $scripts[] = implode("\n", $this->js[self::POS_LOAD]);
            }
            if (!empty($scripts)) {
                $lines[] = Html::script(implode("\n", $scripts));
            }
        } else {
            if (!empty($this->js[self::POS_END])) {
                $lines[] = Html::script(implode("\n", $this->js[self::POS_END]));
            }
            if (!empty($this->js[self::POS_READY])) {
                $js = "jQuery(function ($) {\n" . implode("\n", $this->js[self::POS_READY]) . "\n});";
                $lines[] = Html::script($js);
            }
            if (!empty($this->js[self::POS_LOAD])) {
                $js = "jQuery(window).on('load', function () {\n" . implode("\n", $this->js[self::POS_LOAD]) . "\n});";
                $lines[] = Html::script($js);
            }
        }

        return empty($lines) ? '' : implode("\n", $lines);
    }

    /**
     * @inheritdoc
     */
    protected function renderHeadHtml()
    {
        if (!Yii::$app->request->isAjax) {
            // Add Apple touch icons
            // https://developer.apple.com/library/archive/documentation/AppleApplications/Reference/SafariWebContent/ConfiguringWebApplications/ConfiguringWebApplications.html
            $this->registerLinkTag(
                [
                    'rel' => 'apple-touch-icon',
                    'href' => Yii::$app->img->icon->getUrl(['square' => 152]),
                    'sizes' => '152x152',
                ],
            );
            $this->registerLinkTag(
                [
                    'rel' => 'apple-touch-icon',
                    'href' => Yii::$app->img->icon->getUrl(['square' => 180]),
                    'sizes' => '180x180',
                ],
            );
            $this->registerLinkTag(
                [
                    'rel' => 'apple-touch-icon',
                    'href' => Yii::$app->img->icon->getUrl(['square' => 167]),
                    'sizes' => '167x167',
                ],
            );

            // Chrome, Firefox & Co.
            $this->registerLinkTag(
                ['rel' => 'icon', 'href' => Yii::$app->img->icon->getUrl(['square' => 192]), 'sizes' => '192x192'],
            );
            $this->registerLinkTag(
                ['rel' => 'icon', 'href' => Yii::$app->img->icon->getUrl(['square' => 96]), 'sizes' => '96x96'],
            );
            $this->registerLinkTag(
                ['rel' => 'icon', 'href' => Yii::$app->img->icon->getUrl(['square' => 32]), 'sizes' => '32x32'],
            );

            if (Yii::$app->installationState->hasState(InstallationState::STATE_INSTALLED)) {
                PwaService::registerHeadTags($this);
                $this->meta->registerMetaTags();
            }
            parent::registerCsrfMetaTags();
        }

        $lines = [];

        if (!empty($this->js[self::POS_HEAD])) {
            $lines[] = Html::script(implode("\n", $this->js[self::POS_HEAD]));
        }

        $this->js[self::POS_HEAD] = null;

        $layerOrder = Yii::$app->request->isAjax ? '' : $this->renderCssLayerOrder() . "\n";

        return $layerOrder . parent::renderHeadHtml() . (empty($lines) ? '' : implode("\n", $lines));
    }

    /**
     * @inheritdoc
     */
    public function registerJsFile($url, $options = [], $key = null)
    {
        $cacheBustedUrl = $this->addCacheBustQuery($url);
        foreach (static::$preload as $fileName) {
            if (strpos($url, (string)$fileName)) {
                $this->registerPreload($cacheBustedUrl, 'script');
            }
        }

        Html::setNonce($options);
        parent::registerJsFile($this->addCacheBustQuery($url), $options, $key);
    }

    /**
     * @inheritdoc
     *
     * The option `layer` (since 1.20) puts the stylesheet into a cascade layer (see [[ThemeHelper::CSS_LAYERS]]),
     * e.g. `['layer' => 'modules']`: it is imported with `<style>@import url(…) layer(…)</style>`, as a `<link>`
     * cannot name a layer. With options other than `media` (e.g. `id`, `integrity`, `crossorigin`) it stays a
     * `<link>` outside of the layers.
     */
    public function registerCssFile($url, $options = [], $key = null)
    {
        $cacheBustedUrl = $this->addCacheBustQuery($url);
        foreach (static::$preload as $fileName) {
            if (strpos($url, (string)$fileName)) {
                $this->registerPreload($cacheBustedUrl, 'style');
            }
        }

        $layer = ArrayHelper::remove($options, 'layer');
        if (is_string($layer) && preg_match('/^[a-z_][\w-]*(\.[a-z_][\w-]*)*$/i', $layer)
            && array_diff(array_keys($options), ['media']) === []
            && !preg_match('/[<>{};"\\\\]/', (string)($options['media'] ?? ''))) {
            // `<link>` has no cascade layer: the stylesheet is imported into it instead (the same request, cached
            // the same way). A `media` that could break out of the `@import` keeps the `<link>`, which escapes it.
            // `data-href` lets humhub.client.js drop a duplicate import that an AJAX response adds.
            $url = Yii::getAlias($cacheBustedUrl);
            $this->cssFiles[$key ?: $url] = Html::style(
                '@import url("' . addcslashes($url, '"\\') . '") layer(' . $layer . ')'
                . (empty($options['media']) ? '' : ' ' . $options['media']) . ';',
                array_filter(['data-href' => $url, 'data-layer' => $layer, 'nonce' => Html::getNonce()]),
            );
            return;
        }

        parent::registerCssFile($cacheBustedUrl, $options, $key);
    }

    /**
     * The order of the cascade layers ([[ThemeHelper::CSS_LAYERS]]), before any stylesheet: the first stylesheet
     * that names a layer would otherwise decide its place, e.g. a module's before the `theme.css`.
     *
     * @since 1.20
     */
    protected function renderCssLayerOrder(): string
    {
        return Html::style('@layer ' . implode(', ', ThemeHelper::CSS_LAYERS) . ';', array_filter(['nonce' => Html::getNonce()]));
    }

    protected function registerPreload($url, $as)
    {
        $url = Yii::getAlias($url);
        if (!in_array($url, static::$preloaded, true)) {
            $this->registerLinkTag((['rel' => 'preload', 'as' => $as, 'href' => $url]));
            static::$preloaded[] = $url;
        }
    }

    /**
     * Adds cache bust query string to given url if no query is present
     *
     * @param string $url
     * @return string the URL with cache bust paramter
     */
    protected function addCacheBustQuery($url)
    {
        if (!str_contains($url, '?')) {
            $file = str_replace('@web', '@webroot', $url);
            if (str_starts_with($file, '/')) {
                $file = '@webroot' . $file;
            }

            $file = Yii::getAlias($file);
            if (file_exists($file)) {
                $url .= '?v=' . filemtime($file);
            } else {
                $url .= '?v=' . urlencode(Yii::$app->version);
            }
        }

        return $url;
    }

    public function setStatusMessage($type, $message)
    {
        Yii::$app->getSession()->setFlash('view-status', [$type => $message]);
    }

    public function saved()
    {
        $this->success(Yii::t('base', 'Saved'));
    }

    public function info($message)
    {
        $this->setStatusMessage('info', $message);
    }

    public function success($message)
    {
        $this->setStatusMessage('success', $message);
    }

    public function error($message)
    {
        $this->setStatusMessage('error', $message);
    }

    public function warn($message)
    {
        $this->setStatusMessage('warn', $message);
    }

    /**
     * @inheritdoc
     */
    public function endBody()
    {
        // Flush jsConfig needed for all types of requests (including pjax/ajax)
        $this->flushJsConfig();

        // In case of pjax we have to add the title manually, pjax will remove this node
        if (Yii::$app->request->isPjax) {
            echo '<title>' . Html::encode($this->pageTitle) . '</title>';
        }

        if (Yii::$app->installationState->hasState(InstallationState::STATE_INSTALLED)) {
            // Here, not in renderHeadHtml(): the CSS files of asset bundles registered there are no longer rendered
            if (!Yii::$app->request->isAjax) {
                Yii::$app->appearance->registerHead($this);
            }

            if (Yii::$app->getSession()->hasFlash('view-status')) {
                $viewStatus = Yii::$app->getSession()->getFlash('view-status');
                $type = strtolower((string)key($viewStatus));
                // The status bar renders the message as text (StatusBar.vue), so the
                // message travels as a JSON string literal instead of being HTML-encoded
                // and interpolated into one - the latter needed a `&quot;` strip to stay
                // syntactically valid, which silently dropped every double quote from the
                // message.
                $value = trim((string)array_values($viewStatus)[0]);
                $this->registerJs(
                    'humhub.modules.ui.status.' . $type . '(' . Json::encode($value) . ')',
                    View::POS_END,
                    'viewStatusMessage',
                );
            }

            if (Yii::$app->session->hasFlash('executeJavascript')) {
                $position = self::POS_READY;
                if (Yii::$app->session->hasFlash('executeJavascriptPosition')) {
                    $position = Yii::$app->session->hasFlash('executeJavascriptPosition');
                }
                $this->registerJs(Yii::$app->session->getFlash('executeJavascript'), $position);
            }
        }

        if (Yii::$app->request->isPjax) {
            $this->registerViewContext();
            echo LayoutAddons::widget();
            $this->flushJsConfig();
        }

        if (Yii::$app->request->isAjax) {
            return parent::endBody();
        }

        // Since the JsConfig accesses user queries it fails before installation.
        if (Yii::$app->installationState->hasState(InstallationState::STATE_INSTALLED)) {
            CoreJsConfig::widget();
        }

        // Add LayoutAddons and jsConfig registered by addons
        echo LayoutAddons::widget();
        $this->registerViewContext();
        $this->flushJsConfig();

        return parent::endBody();
    }

    /**
     * Registers the client viewContext.
     */
    private function registerViewContext()
    {
        if (!empty(static::$viewContext)) {
            $this->registerJs(
                'humhub.modules.ui.view.setViewContext("' . static::$viewContext . '")',
                View::POS_END,
                'viewContext',
            );
        }
    }

    /**
     * Writes the currently registered jsConfig entries and flushes the the config array.
     *
     * @param string $key see View::registerJs
     * @since v1.2
     */
    protected function flushJsConfig($key = null)
    {
        if (!empty($this->jsConfig)) {
            $jsConfig = 'humhub.config.set(' . json_encode($this->jsConfig) . ')';
            if (Yii::$app->request->isAjax) {
                // This fix is required only on AJAX request!
                // Put JS config code into the "jsFiles" array, in order to call it before
                // the module JS file where the config must be already initialised.
                $this->jsFiles[self::POS_HEAD][$key ?: md5($jsConfig)] = Html::script($jsConfig);
            } else {
                $this->registerJs($jsConfig, self::POS_BEGIN, $key);
            }
            $this->jsConfig = [];
        }
    }

    /**
     * @return bool checks if a sidebar exists
     */
    public function hasSidebar()
    {
        return (isset($this->blocks[static::BLOCK_SIDEBAR]) && !ctype_space($this->blocks[static::BLOCK_SIDEBAR]));
    }


    /**
     * Returns the sidebar which is stored in the block called 'sidebar'
     *
     * @return string returns the rendered sidebar
     */
    public function getSidebar()
    {
        if ($this->hasSidebar()) {
            return $this->blocks[static::BLOCK_SIDEBAR];
        }

        return '';
    }

    /**
     * Sets the currently active viewContext.
     * @param $vctx
     * @since 1.7
     */
    public function setViewContext($vctx)
    {
        static::$viewContext = $vctx;
    }

}
