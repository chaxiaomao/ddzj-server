<?php

namespace common\models\c2\entity;

use common\models\c2\query\BlindBoxPartyGroupQuery;
use yii\db\ActiveRecord;

/** Codex：保存稳定桌位，成员关联沿用报名订单的场次和桌号。 */
class BlindBoxPartyGroup extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%blind_box_party_group}}';
    }

    public static function find()
    {
        return new BlindBoxPartyGroupQuery(static::class);
    }
}
