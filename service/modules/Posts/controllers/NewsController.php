<?php

namespace service\modules\Posts\controllers;

use common\helpers\CodeGenerator;
use common\models\c2\entity\Terms;
use common\models\c2\statics\TaxonomyType;
use common\rest\models\c2\statics\ResponseDatum;
use service\controllers\BaseController;
use service\models\c2\entity\News;
use service\models\c2\search\NewsSearch;
use service\models\c2\search\PostsSearch;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Default controller for the `posts` module
 */
class NewsController extends BaseController
{

    // public function actionIndex()
    // {
    //
    //     return ResponseDatum::getSuccessDatum([
    //         'news_category' => Terms::getHashMap('id', 'name', ['taxonomy' => \common\models\c2\statics\TaxonomyType::NEWS_CATEGORY]),
    //     ]);
    // }

    public function actionSearch()
    {
        $searchModel = new NewsSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }

    public function actionDetail($id)
    {

        $id = CodeGenerator::revertPostId($id);
        $model = $this->findModel($id);
        if ($model) {
            $model->updateReadNum();
        }

        return ResponseDatum::getSuccessDatum($model);
    }

    /**
     * Finds the Banner model based on its primary key value.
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
