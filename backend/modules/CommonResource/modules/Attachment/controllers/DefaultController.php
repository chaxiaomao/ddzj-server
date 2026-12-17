<?php

namespace backend\modules\CommonResource\modules\Attachment\controllers;

use common\components\actions\AttachmentUploadAction;
use common\components\actions\FileUploadAction;
use common\components\actions\TranslationAction;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\models\ActiveRecord;
use cza\base\modules\Attachments\ModuleTrait;
use Yii;
use common\models\c2\entity\EntityAttachment;
use common\models\c2\search\EntityAttachment as EntityAttachmentSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\base\Exception;
use yii\helpers\FileHelper;
use yii\helpers\Html;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\web\UploadedFile;

/**
 * DefaultController implements the CRUD actions for EntityAttachment model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'common\models\c2\entity\EntityAttachment';

    use ModuleTrait;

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

            'editor-upload' => [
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

            'file-upload' => [
                'class' => FileUploadAction::className(),
                'onComplete' => function($success, $params) {
                    return ResponseDatum::getSuccessDatum($success);
                }
            ],

        ];
    }


    public function actionUpload()
    {
        if (is_null($modelClass = \Yii::$app->request->post('entityModelClass'))) {
            throw new HttpException(404, Yii::t('cza', "Parameter 'entityModelClass' is required!"));
        }
        if (is_null($attribute = \Yii::$app->request->post('attribute'))) {
            throw new HttpException(404, Yii::t('cza', "Parameter 'attribute' is required!"));
        }

        if (empty($id = \Yii::$app->request->post('id'))) {
            /** @var ActiveRecord $model */
            $model = new $modelClass();
        } else {
            $model = $modelClass::find()->where(['id' => $id,])->one();
        }
        $model->scenario = ActiveRecord::SCENARIO_UPLOAD;
        if ($model->save()) {
            // $model->trigger(ActiveRecord::EVENT_AFTER_UPDATE);
            return ResponseDatum::getSuccessDatum();
        }
        return ResponseDatum::getErrorDatum(null, ['msg' => $model->errors]);
    }

    /**
     * Lists all EntityAttachment models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new EntityAttachmentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
        // return $this->render('index', [
        //     'model' => $this->retrieveModel(),
        //     'searchModel' => $searchModel,
        //     'dataProvider' => $dataProvider,
        // ]);
    }

    /**
     * Displays a single EntityAttachment model.
     * @param integer $id
     * @return mixed
     */
    public function actionView($id)
    {
        $model = $this->retrieveModel($id);

        return ResponseDatum::getSuccessDatum($model->getFilelUrl());
    }

    /**
     * create/update a EntityAttachment model.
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
     * Finds the EntityAttachment model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return EntityAttachment the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = EntityAttachment::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    public function actionDelete($id)
    {
        $model = $this->retrieveModel($id);
        if ($model && $model->delete()) {
            // $model->trigger(ActiveRecord::EVENT_AFTER_UPDATE);
            return ResponseDatum::getSuccessDatum();
        }
        return ResponseDatum::getErrorDatum();
    }

    public function actionDeleteFile($id)
    {
        $model = $this->retrieveModel($id);
        if ($model&& $model->deleteFileByLogicPath() && $model->delete() ) {
            // $model->trigger(ActiveRecord::EVENT_AFTER_UPDATE);
            return ResponseDatum::getSuccessDatum();
        }
        return ResponseDatum::getErrorDatum();
    }

    public function actionMultipleDelete()
    {
        $ids = explode(',', Yii::$app->request->post('ids', []));
        $model = $this->retrieveModel();
        if ($model && $model->multipleDeleteByIds($ids)) {
            // $model->trigger(ActiveRecord::EVENT_AFTER_UPDATE);
            return ResponseDatum::getSuccessDatum();
        }
        return ResponseDatum::getErrorDatum();
    }
}
