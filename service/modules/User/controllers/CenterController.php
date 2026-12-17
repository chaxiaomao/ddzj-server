<?php

namespace service\modules\User\controllers;

use common\rest\models\c2\statics\ResponseDatum;
use frontend\models\CompanyCertificationForm;
use service\models\c2\entity\FeUser;
use service\models\c2\search\CollectionSearch;
use service\rest\controllers\AuthController;
use Yii;

class CenterController extends AuthController
{

    public function actionCollection()
    {
        $searchModel = new CollectionSearch();
        $searchModel->user_id = Yii::$app->user->id;

        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }

}