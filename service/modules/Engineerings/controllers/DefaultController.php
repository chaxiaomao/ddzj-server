<?php

namespace service\modules\Engineerings\controllers;

use common\helpers\CodeGenerator;
use common\models\c2\entity\FeUser;
use common\models\c2\statics\ProjectApplicationState;
use common\models\c2\statics\TaxonomyType;
use common\rest\models\c2\statics\ResponseDatum;
use frontend\models\c2\entity\v1\ProjectApplication;
use frontend\models\c2\search\v1\EngineeringSearch;
use service\models\c2\entity\Engineering;
use service\controllers\BaseController;
use service\models\c2\search\PostsSearch;
use Yii;
use yii\db\Exception;
use yii\web\NotFoundHttpException;

/**
 * Default controller for the `engineerings` module
 */
class DefaultController extends BaseController
{

    public function actionIndex()
    {
        $searchModel = new PostsSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }

    public function actionDetail($id)
    {
        $this->setAuthUser();
        $model = $this->findModel($id);
        $recommend_posts = EngineeringSearch::getLastX(3, TaxonomyType::POSTS_TAG, 'zhongdianxiangmu');
        $project_application = ProjectApplication::find()->where(['posts_id' => $id])->all();

        return ResponseDatum::getSuccessDatum([
            'posts' => $model,
            'recommend_posts' => $recommend_posts,
            'project_application' => $project_application,
        ]);
    }


    /**
     * Finds the Banner model based on its primary key value.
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


}
