<?php

namespace backend\modules\Company\controllers;

use common\components\actions\AttachmentUploadAction;
use common\components\actions\TranslationAction;
use common\models\c2\entity\CompanyMeta;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use common\models\c2\entity\Company;
use common\models\c2\statics\CompanyMetaKey;
use common\models\c2\search\CompanySearch as CompanySearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for Company model.
 */
class DetailController extends AuthController
{
    public $modelClass = 'common\models\c2\entity\CompanyMeta';


    /**
     * Lists all Company models.
     * @return mixed
     */
    public function actionIndex($id)
    {
        $model = Company::findOne($id);
        if ($model) {
            $data = $model->getMetas()->asArray()->all();
            return ResponseDatum::getSuccessDatum($data);
        }
        return ResponseDatum::getSuccessDatum([]);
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
        $metas = CompanyMetaKey::getHashMap('label', 'id');
        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return ResponseDatum::getSuccessDatum($model);
            } else {
                return ResponseDatum::getErrorDatum($model->errors);
            }
        }

        return ResponseDatum::getSuccessDatum(['model' => $model, 'metas' => $metas]);
    }
    
    /**
     * Finds the Company model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return CompanyMeta the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = CompanyMeta::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
