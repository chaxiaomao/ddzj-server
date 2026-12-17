<?php

namespace service\modules\User\controllers;

use common\components\Wechat\WechatApi;
use common\models\c2\entity\Collection;
use common\models\c2\search\VipOrderSearch;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\models\statics\EntityModelStatus;
use service\controllers\BaseController;
use service\models\c2\entity\FeUser;
use service\models\c2\form\WxLoginForm;
use service\models\c2\search\CollectionSearch;
use service\rest\controllers\AuthController;
use Yii;
use yii\web\Controller;
use yii\web\HttpException;

/**
 * Default controller for the `user` module
 */
class OrderController extends AuthController
{


    public function actionSearch()
    {
        $searchModel = new VipOrderSearch();
        $searchModel->uid = Yii::$app->user->id;

        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }


}
