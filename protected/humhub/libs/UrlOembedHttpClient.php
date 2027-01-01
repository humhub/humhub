<?php

namespace humhub\libs;

use Yii;
use yii\helpers\Json;

class UrlOembedHttpClient implements UrlOembedClient
{
    public const RESPONSE_UNAUTHORIZED = 'Unauthorized';

    public const RESPONSE_NOT_FOUND = 'Not Found';

    public const ERROR_RESPONSES = [
        self::RESPONSE_NOT_FOUND,
        self::RESPONSE_UNAUTHORIZED,
    ];

    /**
     * @var int maximum number of redirects followed when fetching an OEmbed URL
     * @since 1.19.7
     */
    public int $maxRedirects = 5;

    /**
     * @inheritdoc
     */
    public function fetchUrl($url)
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, $this->getCurlOptions());
        $return = curl_exec($curl);

        return $this->parseJson($return);
    }

    /**
     * Returns the cURL options for fetching an OEmbed URL.
     *
     * Only HTTP and HTTPS are allowed, also for the targets of redirects, whether a proxy is used or not.
     *
     * @return array
     * @since 1.19.7
     */
    protected function getCurlOptions(): array
    {
        $options = [
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_USERAGENT => $this->getUserAgent(),
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ];

        // Not available when open_basedir is set.
        if (!function_exists('ini_get') || !ini_get('open_basedir')) {
            $options[CURLOPT_FOLLOWLOCATION] = true;
            $options[CURLOPT_MAXREDIRS] = $this->maxRedirects;
        }

        if (Yii::$app->settings->get('proxyEnabled')) {
            $options[CURLOPT_PROXY] = Yii::$app->settings->get('proxyServer');
            $options[CURLOPT_PROXYPORT] = Yii::$app->settings->get('proxyPort');
            if (defined('CURLOPT_PROXYUSERNAME')) {
                $options[CURLOPT_PROXYUSERNAME] = Yii::$app->settings->get('proxyUser');
            }
            if (defined('CURLOPT_PROXYPASSWORD')) {
                $options[CURLOPT_PROXYPASSWORD] = Yii::$app->settings->get('proxyPassword');
            }
            if (defined('CURLOPT_NOPROXY')) {
                $options[CURLOPT_NOPROXY] = Yii::$app->settings->get('proxyNoproxy');
            }
        }

        return $options;
    }

    /**
     * Returns the application name as User-Agent header value, without control characters
     * (e.g. line breaks), which would add further headers or requests.
     *
     * @return string
     * @since 1.19.6
     */
    protected function getUserAgent(): string
    {
        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) Yii::$app->name));
    }

    /**
     * @param $json
     * @return string|null
     */
    protected function parseJson($json)
    {
        try {
            if (!empty($json) && !in_array($json, static::ERROR_RESPONSES, true)) {
                return Json::decode($json);
            }
        } catch (\Exception $ex) {
            Yii::warning("Error decoding JSON from OEmbed URL:\n" . $json
                . "\n\n" . $ex->getTraceAsString());
        }

        return null;
    }
}
