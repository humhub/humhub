<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2016 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space\components;

use humhub\modules\space\Module;
use Yii;
use yii\helpers\Inflector;
use yii\validators\StringValidator;
use yii\validators\Validator;
use humhub\modules\space\models\Space;
use yii\validators\StringValidator;

/**
 * UrlValidator for space urls
 *
 * @since 1.1
 * @author Luke
 */
class UrlValidator extends Validator
{
    /**
     * @var Space
     */
    public $space;

    /**
     * @inheritdoc
     */
    public function validateAttribute($model, $attribute)
    {
        $value = mb_strtolower((string) $model->$attribute);

        /** @var Module $module */
        $module = Yii::$app->getModule('space');

        $stringValidator = new StringValidator([
            'max' => $module->maximumSpaceUrlLength,
            'min' => $module->minimumSpaceUrlLength,
        ]);
        if (!$stringValidator->validate($value, $error)) {
            $this->addError($model, $attribute, $error);
            return;
        }

        if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $value)) {
            $this->addError($model, $attribute, Yii::t('SpaceModule.manage', 'The url contains illegal characters!'));
        }

        // Spaces are also addressed by their GUID, see UrlRule
        $query = Space::find()->where(['or', ['url' => $value], ['guid' => $value]]);
        if (!$this->space->isNewRecord) {
            $query->andWhere(['!=', 'id', $this->space->id]);
        }
        if ($query->count() > 0) {
            $this->addError($model, $attribute, Yii::t('SpaceModule.manage', 'The URL has already been taken.'));
        }

    }

    /**
     * Generate a unique space url
     *
     * @param string $name
     * @return string a unique space url
     */
    public static function autogenerateUniqueSpaceUrl($name)
    {
        $maxUrlLength = 45;

        $name = (string) $name;
        $language = explode('-', Yii::$app->language)[0];
        if ($language === 'de') {
            // German is the only language with its own ASCII rule in ICU: ä → ae, ö → oe, ü → ue
            $name = Inflector::transliterate($name, 'de-ASCII');
        } elseif (in_array($language, ['fr', 'it', 'ca'], true)) {
            // An elided article stays a word of its own: l'équipe → l-equipe
            $name = str_replace(["'", '’'], ' ', $name);
        }

        $url = trim(substr(Inflector::slug($name), 0, $maxUrlLength - 4), '-');

        // Get a list of all similar space urls
        $existingSpaceUrls = [];
        foreach (Space::find()->where(['LIKE', 'url', $url . '%', false])->all() as $space) {
            $existingSpaceUrls[] = $space->url;
        }
        if (Space::find()->where(['guid' => $url])->exists()) {
            $existingSpaceUrls[] = $url;
        }

        // Url is free
        if (!in_array($url, $existingSpaceUrls)) {
            return $url;
        }

        // Add number to taken url
        for ($i = 0, $existingSpaceUrlsCount = count($existingSpaceUrls); $i <= $existingSpaceUrlsCount; $i++) {
            $tryUrl = $url . ($i + 2);
            if (!in_array($tryUrl, $existingSpaceUrls)) {
                return $tryUrl;
            }
        }

        // Shouldn't never happen - failed
        return '';
    }

}
