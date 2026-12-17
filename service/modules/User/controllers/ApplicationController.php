<?php

namespace service\modules\User\controllers;

use common\rest\models\c2\statics\ResponseDatum;
use frontend\models\CompanyCertificationForm;
use service\models\c2\entity\FeUser;
use service\rest\controllers\AuthController;
use Yii;

class ApplicationController extends AuthController
{

    public function actionIndex()
    {
        /** @var FeUser $user */
        $user = Yii::$app->user->identity;
        $data = $user->getProjectApplications(Yii::$app->request->queryParams);

        return ResponseDatum::getSuccessDatum($data);
    }

}