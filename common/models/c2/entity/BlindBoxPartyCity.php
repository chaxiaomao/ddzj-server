<?php

namespace common\models\c2\entity;

use common\models\c2\query\BlindBoxPartyCityQuery;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/** Codex：组局业务的开放城市和定位中心。 */
class BlindBoxPartyCity extends \cza\base\models\ActiveRecord
{
    public static function tableName()
    {
        return '{{%blind_box_party_city}}';
    }

    public static function find()
    {
        return new BlindBoxPartyCityQuery(static::class);
    }

    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'timestamps' => ['class' => TimestampBehavior::class, 'value' => new Expression('CURRENT_TIMESTAMP')],
        ]);
    }

    public function rules()
    {
        return [
            [['code', 'name', 'latitude', 'longitude'], 'required'],
            ['code', 'match', 'pattern' => '/\A[0-9]{6}\z/'],
            ['code', 'unique'],
            ['name', 'string', 'max' => 32],
            ['latitude', 'number', 'min' => -90, 'max' => 90],
            ['longitude', 'number', 'min' => -180, 'max' => 180],
            ['status', 'in', 'range' => [0, 1]],
            ['position', 'integer', 'min' => 0],
        ];
    }
}
