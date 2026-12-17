<?php

namespace console\controllers;

use common\models\c2\entity\VipOrder;
use common\models\c2\statics\PayOrderState;
use yii\console\Controller;

class OrderController extends Controller
{

    public function actionQuery()
    {
        $orders = VipOrder::findAll(['pay_state' => PayOrderState::INIT_ORDER]);
        foreach ($orders as $order) {
            if ($order->updateSearchResult()) {
                echo $order->order_no . "\n";
            }
        }
    }
}