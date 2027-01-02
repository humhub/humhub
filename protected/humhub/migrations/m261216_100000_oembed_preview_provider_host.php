<?php

use humhub\helpers\Html;
use yii\db\Migration;
use yii\db\Query;

/**
 * Up to 1.19.5 the `data-oembed-provider` attribute of an oEmbed preview contained the complete
 * endpoint of the provider, including credentials such as an `access_token`. The previews cached
 * in `url_oembed` are returned as stored, so their attribute is reduced to the host of the endpoint,
 * as new previews have it.
 */
class m261216_100000_oembed_preview_provider_host extends Migration
{
    private const BATCH_SIZE = 500;

    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $lastUrl = '';
        do {
            $rows = (new Query())
                ->select(['url', 'preview'])
                ->from('url_oembed')
                ->where(['>', 'url', $lastUrl])
                ->andWhere(['like', 'preview', 'data-oembed-provider='])
                ->orderBy(['url' => SORT_ASC])
                ->limit(self::BATCH_SIZE)
                ->all($this->db);

            foreach ($rows as $row) {
                $lastUrl = $row['url'];

                $preview = preg_replace_callback(
                    '/(data-oembed-provider=")([^"]*)(")/',
                    fn($matches): string => $matches[1]
                        . Html::encode((string) parse_url(html_entity_decode($matches[2]), PHP_URL_HOST))
                        . $matches[3],
                    (string) $row['preview'],
                );

                if ($preview !== null && $preview !== $row['preview']) {
                    $this->db->createCommand()
                        ->update('url_oembed', ['preview' => $preview], ['url' => $row['url']])
                        ->execute();
                }
            }
        } while (count($rows) === self::BATCH_SIZE);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m261216_100000_oembed_preview_provider_host cannot be reverted.\n";

        return false;
    }
}
