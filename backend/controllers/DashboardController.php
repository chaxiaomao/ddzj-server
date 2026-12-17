<?php

namespace backend\controllers;

use common\models\c2\entity\FeUser;
use common\models\c2\entity\Partner;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;

class DashboardController extends AuthController
{
    public function actionIndex()
    {
        /** @var Partner $partner */
        $partner = \Yii::$app->user->identity->partner;

        if ($partner && !empty($partner->ext)) {

            //// 邀请码申请通知
            $promo_code_apply_data = [];
            $ext = json_decode($partner->ext, true);
            if (isset($ext['promo_code_apply_log'])) {
                $promo_code_apply_log = $ext['promo_code_apply_log'];

                // uasort($promo_code_apply_log, function ($a, $b) {
                //     $timestampA = strtotime($a);
                //     $timestampB = strtotime($b);
                //     return $timestampB - $timestampA;
                // });

                foreach ($promo_code_apply_log as $k => $v) {
                    $user = FeUser::findOne($k);
                    $promo_code_apply_data[] = [
                        'username' => $user ? $user->username : '',
                        'apply_at' => $v,
                    ];
                }
            }

            return ResponseDatum::getSuccessDatum(['promo_code_apply_log' => $promo_code_apply_data]);
        }
        return ResponseDatum::getErrorDatum();
    }

}