<?php

namespace service\modules\User\controllers;

use common\rest\models\c2\statics\ResponseDatum;
use frontend\models\CompanyCertificationForm;
use service\models\c2\entity\FeUser;
use service\rest\controllers\AuthController;
use Yii;

class ProfileController extends AuthController
{

    public function actionIndex()
    {
        $user = FeUser::findOne(Yii::$app->user->id);
        return ResponseDatum::getSuccessDatum($user);
    }

    public function actionEdit()
    {
        /** @var FeUser $user */
        $user = Yii::$app->user->identity;
        $nickname = Yii::$app->request->post('nickname');
        $user->updateAttributes([
            'nickname' => $nickname
        ]);

        return ResponseDatum::getSuccessDatum($user);
    }

}