<?php

namespace frontend\models\c2\entity;

/** Codex：序列化公开城市目录，不返回管理属性。 */
class BlindBoxPartyCity extends \common\models\c2\entity\BlindBoxPartyCity
{
    public static function openCatalog()
    {
        $rows = static::find()->active()->orderBy(['position' => SORT_ASC, 'code' => SORT_ASC])->all();
        return array_map(static function ($city) {
            return [
                'code' => $city->code,
                'name' => $city->name,
                'latitude' => (float) $city->latitude,
                'longitude' => (float) $city->longitude,
            ];
        }, $rows);
    }
}
