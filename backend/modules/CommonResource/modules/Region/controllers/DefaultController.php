<?php

namespace backend\modules\CommonResource\modules\Region\controllers;

use common\models\c2\entity\RegionCity;
use common\models\c2\entity\RegionCountry;
use common\models\c2\entity\RegionDistrict;
use common\models\c2\entity\RegionProvince;
use common\models\c2\statics\RegionType;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use common\models\c2\entity\Region;
use common\models\c2\search\Region as RegionSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for Region model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'common\models\c2\entity\Region';

    public function actionCountryCity()
    {
        // $country = RegionCountry::find()->all();
        // $citys = RegionCity::find()->all();
        $country = RegionCountry::getHashMap('label', 'id', ['type' => RegionType::TYPE_COUNTRY]);
        $citys = RegionCity::getHashMap('label', 'id', ['type' => RegionType::TYPE_CITY]);
        return ResponseDatum::getSuccessDatum([
            'country' => $country,
            'citys' => $citys,
        ]);
    }


    public function actionOptions()
    {
        $type = Yii::$app->request->get('type', -1);
        if ($type >= 0) {
            $data = RegionCountry::getHashMap('label', 'id', ['type' => $type]);
            return ResponseDatum::getSuccessDatum($data);
        }
        // $country = RegionCountry::find()->all();
        // $citys = RegionCity::find()->all();
        $countrys = RegionCountry::getHashMap('label', 'id', ['type' => RegionType::TYPE_COUNTRY]);
        $citys = RegionCity::getHashMap('label', 'id', ['type' => RegionType::TYPE_CITY]);
        $provinces = RegionProvince::getHashMap('label', 'id', ['type' => RegionType::TYPE_PROVINCE]);
        $districts = RegionDistrict::getHashMap('label', 'id', ['type' => RegionType::TYPE_DISTRICT]);
        return ResponseDatum::getSuccessDatum([
            'countrys' => $countrys,
            'citys' => $citys,
            'provinces' => $provinces,
            'districts' => $districts,
        ]);
    }

    /**
     * Lists all Region models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new RegionSearch();
        return ResponseDatum::getSuccessDatum($searchModel->all());
        // $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        // return $dataProvider;
        // return $this->render('index', [
        //     'model' => $this->retrieveModel(),
        //     'searchModel' => $searchModel,
        //     'dataProvider' => $dataProvider,
        // ]);
    }

    /**
     * Lists all Region models.
     * @return mixed
     */
    public function actionIndex2()
    {
        $searchModel = new RegionSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        return $dataProvider;
    }

    /**
     * Displays a single Region model.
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
     * create/update a Region model.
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
                return ResponseDatum::getErrorDatum($model->errors);
            }
        }

        return ResponseDatum::getSuccessDatum($model);
    }
    
    /**
     * Finds the Region model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Region the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Region::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
