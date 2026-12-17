<?php

namespace service\modules\User\controllers;

use common\rest\models\c2\statics\ResponseDatum;
use frontend\models\CompanyCertificationForm;
use service\models\c2\entity\Company;
use service\rest\controllers\AuthController;
use Yii;

class CertificationController extends AuthController
{
    public function actionApply($id = null)
    {

        if (!$id) {
            $model = new CompanyCertificationForm();
            $model->loadDefaultValues();
        }

        if (isset($model) && $model->load(Yii::$app->request->post())) {
            if ($model->validate() && $model->save()) {
                $model->sendFang('13242461537', $model->name);
                return ResponseDatum::getSuccessDatum([
                    'entityModelClass' => 'frontend\models\CompanyCertificationForm',
                    'attribute' => 'business_license',
                    'id' => $model->id,
                ]);
            }
        }

        return ResponseDatum::getErrorDatum(null, ['msg' => $model->errors]);
    }

    public function actionView()
    {
        $uid = Yii::$app->user->id;
        $model = Company::findOne(['user_id' => $uid]);
        return ResponseDatum::getSuccessDatum($model);
    }

}