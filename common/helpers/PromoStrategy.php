<?php

namespace common\helpers;

use common\models\c2\entity\PromoCode;
use common\models\c2\entity\VipOrder;

class PromoStrategy
{

    /**
     * @param $uid
     * @param VipOrder $order
     * @return int|mixed
     */
    public static function getVipDiscount($uid, $order)
    {
        $model = PromoCode::find()->where(['used_by' => $uid])->orderBy(['id' => SORT_DESC])->one();
        if ($model && $model->used_at == null) {
            $data = json_decode($model->data, true);
            $discount = isset($data['discount']) ? $data['discount'] : 0;
            return $order->total_amount - intval($discount);
        }
        return $order->total_amount;
    }

}