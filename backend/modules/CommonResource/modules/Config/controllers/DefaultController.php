<?php

namespace backend\modules\CommonResource\modules\Config\controllers;

use common\models\c2\statics\FeUserType;
use common\models\c2\statics\RegistrationFromType;
use common\models\c2\statics\RegistrationSrcType;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use common\models\c2\entity\Config;
use common\models\c2\search\ConfigSearch as ConfigSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for Config model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'common\models\c2\entity\Config';
    
    /**
     * Lists all Config models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new ConfigSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
        // return $this->render('index', [
        //     'model' => $this->retrieveModel(),
        //     'searchModel' => $searchModel,
        //     'dataProvider' => $dataProvider,
        // ]);
    }

    /**
     * Displays a single Config model.
     * @param integer $id
     * @return mixed
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * create/update a Config model.
     * fit to pajax call
     * @return mixed
     */
    public function actionEdit($id = null) 
    {
        $model = $this->retrieveModel($id);
        
        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return ResponseDatum::getSuccessDatum($model);
            } else {
                return ResponseDatum::getErrorDatum(null, ['msg' => $model->errors]);
            }
        }

        return ResponseDatum::getSuccessDatum($model);
    }
    
    /**
     * Finds the Config model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Config the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Config::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    public function actionInitAll()
    {
        $partnerId = Yii::$app->user->getPartnerId();
        ///config
        /// partner ext
        /// constant data

        if ($partnerId) {
            $feusertypes[] = ['label' => Yii::t('app.c2', 'Promoter'), 'value' => FeUserType::TYPE_PROMOTER];
        } else {
            $feusertypes = [];
            foreach (FeUserType::getHashMap('id', 'label') as $k => $item) {
                $feusertypes[] = ['label' => $item, 'value' => $k];
            }
        }

        $registration_from = [];
        foreach (RegistrationFromType::getHashMap('id', 'label') as $k => $item) {
            $registration_from[] = ['label' => $item, 'value' => $k];
        }

        $registration_src_type = [];
        foreach (RegistrationSrcType::getHashMap('id', 'label') as $k => $item) {
            $registration_src_type[] = ['label' => $item, 'value' => $k];
        }

        return ResponseDatum::getSuccessDatum([
            'fe_user_type' => $feusertypes,
            'registration_from' => $registration_from,
            'registration_src_type' => $registration_src_type,
        ]);
    }

}
