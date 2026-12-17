<?php

namespace backend\modules\News\controllers;

use backend\models\c2\entity\News;
use common\components\actions\AttachmentUploadAction;
use common\components\actions\TranslationAction;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\vendor\widgets\plupload\PluploadAction;
use Yii;
use backend\models\c2\search\NewsSearch as NewsSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for News model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'backend\models\c2\entity\News';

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
     * Lists all News models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new NewsSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }
    /**
     * Lists all News models.
     * @return mixed
     */
    public function actionUserPosts()
    {
        $searchModel = new NewsSearch();
        $dataProvider = $searchModel->searchUserPosts(Yii::$app->request->queryParams);

        return $dataProvider;
    }

    /**
     * Displays a single News model.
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
     * create/update a News model.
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

    /**
     * Finds the News model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return News the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = News::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
