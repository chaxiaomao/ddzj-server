<?php

namespace backend\modules\Company\controllers;

use backend\models\c2\entity\Company;
use backend\models\c2\search\CompanySearch;
use common\models\c2\entity\Industry;
use common\models\c2\entity\Terms;
use common\models\c2\statics\CompanyState;
use common\models\c2\statics\TaxonomyType;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for Company model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'backend\models\c2\entity\Company';
    
    /**
     * Lists all Company models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new CompanySearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        return $dataProvider;
//        return $this->render('index', [
//            'model' => $this->retrieveModel(),
//            'searchModel' => $searchModel,
//            'dataProvider' => $dataProvider,
//        ]);
    }

    /**
     * Displays a single Company model.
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
     * create/update a Company model.
     * fit to pajax call
     * @return mixed
     */
    public function actionEdit($id = null) 
    {
        $model = $this->retrieveModel($id);
        $model->loadDefaultValues();

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return ResponseDatum::getSuccessDatum($model);
//                Yii::$app->session->setFlash($model->getMessageName(), [Yii::t('app.c2', 'Saved successful.')]);
            } else {
                return ResponseDatum::getErrorDatum(null, ['msg' => $model->errors]);
//                Yii::$app->session->setFlash($model->getMessageName(), $model->errors);
            }
        }
        return ResponseDatum::getSuccessDatum($model);
//        return (Yii::$app->request->isAjax) ? $this->renderAjax('edit', [ 'model' => $model,]) : $this->render('edit', [ 'model' => $model,]);
    }

    public function actionTermRs($id = null, $type = 'com') {
        $query = Terms::find();
        $query->orWhere(['taxonomy' => TaxonomyType::COMPANY_TAG]);
        $query->orWhere(['taxonomy' => TaxonomyType::COMPANY_INDUSTRY]);
        $query->orWhere(['taxonomy' => TaxonomyType::COMPANY_INDUSTRY_LV2]);
        $data = $query->asArray()->all();

        $_terms = [];
        foreach ($data as $datum) {
            $_terms[$datum['taxonomy']][] = $datum;
        }

        return ResponseDatum::getSuccessDatum([
            'rs' => Terms::getTermsIds2($id, $type),
            'terms' => $_terms
        ]);
    }

    public function actionCertificate($id)
    {
        $model = $this->retrieveModel($id);

        if ($model->certificate()) {
            return ResponseDatum::getSuccessDatum(null, ['message' => Yii::t('cza', 'Operation completed successfully!')]);
        } else {
            return  ResponseDatum::getErrorDatum(null, ['message' => Yii::t('cza', 'Error: operation can not finish!!')]);
        }
    }
    
    /**
     * Finds the Company model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Company the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Company::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
