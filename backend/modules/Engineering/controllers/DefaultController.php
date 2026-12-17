<?php

namespace backend\modules\Engineering\controllers;

use backend\models\c2\entity\Engineering;
use backend\models\c2\entity\Posts;
use common\components\actions\AttachmentUploadAction;
use common\components\actions\TranslationAction;
use common\models\c2\entity\PostsMeta;
use common\models\c2\statics\PostsMetaKey;
use common\models\c2\statics\TaxonomyType;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use backend\models\c2\search\EngineeringSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for Engineering model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'backend\models\c2\entity\Engineering';

    public function actions()
    {
        return [
            // 'galleryapi' => [
            //     'class' => GalleryManagerAction::className(),
            //     // mappings between type names and model classes (should be the same as in behaviour)
            //     'types' => [
            //         'sss' => CmsBlockItem::className()
            //     ],
            //     'modelClass'=>'common\models\c2\entity\CmsBlockItem',
            //
            // ],

            'trans' => [
                'class' => TranslationAction::className(),
                'modelClass' => 'common\models\c2\entity\PostsLang',
            ],

            'images-sort' => [
                'class' => \cza\base\components\actions\common\AttachmentSortAction::className(),
                'attachementClass' => \common\models\c2\entity\EntityAttachmentImage::className(),
            ],
            'images-delete' => [
                'class' => \cza\base\components\actions\common\AttachmentDeleteAction::className(),
                'attachementClass' => \common\models\c2\entity\EntityAttachmentImage::className(),
            ],
            'images-upload' => [
                'class' => AttachmentUploadAction::className(),
                'attachementClass' => \common\models\c2\entity\EntityAttachmentImage::className(),
                'onComplete' => function($filePath, $params) {
                    $accessUrl = Yii::$app->params['config']['upload']['accessUrl'];
                    return [
                        'errno' => 0,
                        'data' => [
                            'url' => $accessUrl . $filePath,
                            // 'alt' => '',
                            // 'href' => '',
                        ],
                    ];
                }
            ],

        ];
    }
    
    /**
     * Lists all Engineering models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new EngineeringSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }

    /**
     * Displays a single Engineering model.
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
     * create/update a Engineering model.
     * fit to pajax call
     * @return mixed
     */
    public function actionEdit($id = null) 
    {
        $model = $this->retrieveModel($id);
        if ($model->load(Yii::$app->request->post())) {
            if ($model->validate() && $model->save()) {
                return ResponseDatum::getSuccessDatum($model);
            } else {
                return ResponseDatum::getErrorDatum($model->errors, ['msg' => $model->errors]);
            }
        }

        return ResponseDatum::getSuccessDatum($model);
    }

    public function actionEditMetas($id, $k = PostsMetaKey::PROJECT_DETAIL)
    {
        $model = Posts::findOne($id);
        if ($model && Yii::$app->request->isPost) {
            if ($model->updateMetas(Yii::$app->request->post('metas'), $k)) {
                return ResponseDatum::getSuccessDatum();
            } else {
                return ResponseDatum::getErrorDatum(null, ['msg' => $model->errors]);
            }
        }

        return ResponseDatum::getErrorDatum();

    }

    public function actionProjectDetail($id)
    {
        $model = PostsMeta::findOne(['posts_id' => $id, 'meta_key' => PostsMetaKey::PROJECT_DETAIL]);
        if ($model) {
            return ResponseDatum::getSuccessDatum(json_decode($model->meta_value, true));
        }
        return ResponseDatum::getErrorDatum();
    }


    public function actionMetas($id, $k = PostsMetaKey::PROJECT_DETAIL, $m = false)
    {
        $model = PostsMeta::findOne(['posts_id' => $id, 'meta_key' => $k]);
        if ($m) {
            return ResponseDatum::getSuccessDatum(['model' => Posts::findOne($id), 'metas' => $model ? json_decode($model->meta_value, true) : null]);
        }
        return ResponseDatum::getSuccessDatum($model ? json_decode($model->meta_value, true) : null);
    }

    /**
     * Finds the Engineering model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Engineering the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Engineering::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    public function actionProjectType($id)
    {
        $model = $this->findModel($id);
        $type = $model->getProjectType();
        return ResponseDatum::getSuccessDatum($type);
    }

    public function actionType($id)
    {
        $model = $this->findModel($id);
        $type = $model->getProjectType();
        return ResponseDatum::getSuccessDatum($type);
    }

}
