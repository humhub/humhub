<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2021 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\widgets;

use humhub\interfaces\TabbedFormModel;
use yii\base\Model;

class TestTabbedFormModel extends Model implements TabbedFormModel
{
    /**
     * @var string
     */
    public $firstname;

    /**
     * @var string
     */
    public $lastname;

    /**
     * @var string
     */
    public $email;

    /**
     * @var int
     */
    public $countryId;

    /**
     * @var int
     */
    public $stateId;

    /**
     * @var int
     */
    public $cityId;

    /**
     * @inheritdoc
     */
    public function attributeLabels(): array
    {
        return [
            'firstname' => 'First name',
            'lastname' => 'Last name',
            'email' => 'E-mail address',
            'countryId' => 'Country',
            'stateId' => 'State',
            'cityId' => 'City',
        ];
    }

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['firstname', 'lastname', 'email'], 'string'],
            [['countryId', 'stateId', 'cityId'], 'integer'],
            [['email', 'countryId'], 'required'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function getTabs(): array
    {
        return [
            [
                'label' => 'First tab',
                'view' => 'tab-first',
                'fields' => ['firstname', 'lastname', 'email'],
            ],
            [
                'label' => 'Second tab',
                'view' => 'tab-second',
                'fields' => ['countryId', 'stateId', 'cityId'],
            ],
        ];
    }
}
