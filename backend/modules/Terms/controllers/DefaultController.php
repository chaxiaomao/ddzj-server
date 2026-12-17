<?php

namespace backend\modules\Terms\controllers;

use common\components\actions\AttachmentUploadAction;
use common\components\actions\TranslationAction;
use common\models\c2\entity\Company;
use common\models\c2\entity\Posts;
use common\models\c2\statics\TaxonomyType;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use common\models\c2\entity\Terms;
use common\models\c2\search\TermsSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\db\Query;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for Terms model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'common\models\c2\entity\Terms';

    public function actions()
    {
        return [
            'trans' => [
                'class' => TranslationAction::className(),
                'modelClass' => 'common\models\c2\entity\TermsLang',
            ],
        ];
    }

    public function actionRs($id = null, $type = null)
    {
        $opts = Terms::getOptionsListV2($type);

        // if ($id) {
        //
        //     $model = Posts::findOne($id);
        //     if ($model) {
        //         return ResponseDatum::getSuccessDatum([
        //             'rs' => $model->getTermsIds($opts),
        //             'opts' => $opts,
        //         ]);
        //     }
        // }

        return ResponseDatum::getSuccessDatum([
            'rs' => Terms::getTermsIds2($id, $type),
            'opts' => $opts,
        ]);
    }

    // public function actionRs4Company($id = null, $type = null)
    // {
    //     $opts = Terms::getOptionsListV1($type);
    //
    //     if ($id) {
    //         $model = Company::findOne($id);
    //         if ($model) {
    //             return ResponseDatum::getSuccessDatum([
    //                 'rs' => $model->getTermsIds($opts),
    //                 'opts' => $opts,
    //             ]);
    //         }
    //     }
    //     return ResponseDatum::getSuccessDatum([
    //         'rs' => [],
    //         'opts' => $opts,
    //     ]);
    // }
    
    /**
     * Lists all Terms models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new TermsSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }

    public function actionTaxonomyType()
    {
        $taxonomy = TaxonomyType::getHashMap('label', 'id');

        return ResponseDatum::getSuccessDatum(['taxonomy' => $taxonomy]);
    }

    /**
     * Displays a single Terms model.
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
     * create/update a Terms model.
     * fit to pajax call
     * @return mixed
     */
    public function actionEdit($id = null) 
    {

        $model = $this->retrieveModel($id);
        $taxonomy = TaxonomyType::getHashMap('label', 'id');
        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return ResponseDatum::getSuccessDatum(['model' => $model, 'taxonomy' => $taxonomy]);
            } else {
                return ResponseDatum::getErrorDatum($model->errors);
            }
        }

        return ResponseDatum::getSuccessDatum(['model' => $model, 'taxonomy' => $taxonomy]);
    }
    
    /**
     * Finds the Terms model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Terms the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Terms::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
