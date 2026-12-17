<?php

namespace service\modules\Company\controllers;

use common\rest\models\c2\statics\ResponseDatum;
use service\controllers\BaseController;
use service\models\c2\entity\Company;
use service\models\c2\entity\Engineering;
use service\models\c2\search\CompanySearch;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Default controller for the `company` module
 */
class DefaultController extends BaseController
{


    public function actionSearch()
    {
        $searchModel = new CompanySearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }

    public function actionDetail($id)
    {
        $this->setAuthUser();
        $model = $this->findModel($id);

        return ResponseDatum::getSuccessDatum($model);
    }


    /**
     * Finds the Banner model based on its primary key value.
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
