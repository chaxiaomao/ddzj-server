<?php

namespace service\controllers;

use common\components\actions\SmsAction;
use common\models\c2\entity\Terms;
use common\models\c2\statics\TaxonomyType;
use common\rest\models\c2\statics\ResponseDatum;
use service\models\c2\search\PostsSearch;
use service\models\c2\search\PreferPostsSearch;
use service\models\FeedbackForm;
use Yii;
use yii\web\Response;

/**
 * Site controller
 */
class SiteController extends BaseController
{

    /**
     * {@inheritdoc}
     */
    // public function behaviors()
    // {
    //     return [
    //         'access' => [
    //             'class' => AccessControl::className(),
    //             'only' => ['logout', 'signup'],
    //             'rules' => [
    //                 [
    //                     'actions' => ['signup'],
    //                     'allow' => true,
    //                     'roles' => ['?'],
    //                 ],
    //                 [
    //                     'actions' => ['logout'],
    //                     'allow' => true,
    //                     'roles' => ['@'],
    //                 ],
    //             ],
    //         ],
    //         'verbs' => [
    //             'class' => VerbFilter::className(),
    //             'actions' => [
    //                 'logout' => ['post'],
    //             ],
    //         ],
    //     ];
    // }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            // 'error' => [
            //     'class' => 'yii\web\ErrorAction',
            // ],
            'captcha' => [
                'class' => 'yii\captcha\CaptchaAction',
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
            'sms-send' => [
                'class' => SmsAction::className(),
            ]
        ];
    }

    /**
     * Displays homepage.
     *
     * @return mixed
     */
    public function actionIndex()
    {
        return ResponseDatum::getSuccessDatum();
    }

    public function actionError()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $exception = Yii::$app->errorHandler->exception;
        return ResponseDatum::getErrorDatum(null, ['msg' => $exception->getMessage()]);
        // return Yii::$app->request->getHostInfo();
    }

    /**
     * Displays homepage.
     *
     * @return mixed
     */
    public function actionTest()
    {

        return [
            "result" => "allow",
            "is_superuser" => true,
        ];
    }

    public function actionSearch()
    {

        $searchModel = new PostsSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }

    public function actionSearch2($prefer_id = -1)
    {
        $this->setAuthUser();
        $searchModel = new PreferPostsSearch();
        $searchModel->prefer_id = $prefer_id;
        $searchModel->uid = Yii::$app->user->id;

        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }

    public function actionSearch3()
    {
        // print_r(Yii::$app->components->mongodb);
        $connection = new \yii\mongodb\Connection([
            'dsn' => 'mongodb://root:123456@mongodb:27017/zycz',
        ]);
        $connection->open();
    }

    public function actionInit()
    {
        $search_countrys = \common\models\c2\entity\Region::getHashMap('id', 'label', ['type' => \common\models\c2\statics\RegionType::TYPE_COUNTRY]);
        $home_countrys = \common\models\c2\entity\Region::getHomeMenu(true);
        $posts_preference_recommend_keywords = ['建筑改造', '采购', '房屋装修', '道路维修'];
        $search_hot_keywords = ['建筑改造', '采购', '房屋装修', '道路维修', '租赁服务', '翻修'];
        $posts_preference_slugs = Terms::getHashMap('id', 'name', ['taxonomy' => TaxonomyType::ENGINEERING_TYPE]);
        $company_industry = Terms::getHashMap('id', 'name', ['taxonomy' => TaxonomyType::COMPANY_INDUSTRY]);
        $new_cate = Terms::getHashMap('id', 'name', ['taxonomy' => TaxonomyType::NEWS_CATEGORY]);

        return ResponseDatum::getSuccessDatum([
           'search_countrys' => $search_countrys,
           'home_countrys' => $home_countrys,
           'posts_preference_recommend_keywords' => $posts_preference_recommend_keywords,
           'posts_preference_slugs' => $posts_preference_slugs,
           'company_industry' => $company_industry,
           'search_hot_keywords' => $search_hot_keywords,
           'new_cate' => $new_cate,
        ]);
    }

    public function actionFeedback()
    {
        $model = new FeedbackForm();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return ResponseDatum::getSuccessDatum();
        }

        return ResponseDatum::getErrorDatum(null, ['msg' => $model->errors]);
    }

}
