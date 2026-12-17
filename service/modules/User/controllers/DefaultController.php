<?php

namespace service\modules\User\controllers;

use common\components\Wechat\WechatApi;
use common\models\c2\entity\Collection;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\models\statics\EntityModelStatus;
use service\controllers\BaseController;
use service\models\c2\entity\FeUser;
use service\models\c2\form\WxLoginForm;
use service\models\c2\search\CollectionSearch;
use service\models\c2\search\PostsSearch;
use service\rest\controllers\AuthController;
use Yii;
use yii\web\Controller;
use yii\web\HttpException;

/**
 * Default controller for the `user` module
 */
class DefaultController extends AuthController
{


    public function actionLogin($code = '', $login_method = 'mobile_number')
    {
        $this->enableCsrfValidation = false;
        $model = new WxLoginForm(['code' => $code, 'login_method' => $login_method]);
        $user = $model->login();
        if ($user) {
            return ResponseDatum::getSuccessDatum($user);
        }
        return ResponseDatum::getErrorDatum(null, ['msg' => $model->errors]);
    }

    public function actionCheckMsk()
    {
        //https://developers.weixin.qq.com/miniprogram/dev/framework/open-ability/signature.html#method-decode
        // GET https://api.weixin.qq.com/wxa/checksession?access_token=ACCESS_TOKEN&signature=SIGNATURE&openid=OPENID&sig_method=SIG_METHOD
        // $client = new WechatApi();
        // print_r($client->getToken());
        //
        // $signature = \hash_hmac('sha256', 'EFrYNacj6j5KkYqCyRUbig==', "");
        //
        // $url = "https://api.weixin.qq.com/wxa/checksession?access_token=78_MjLZHZoQqbqBCCbnfk95HLj2eS3jYpFeNSsXLp7GCLCGAbdUKt_6zHBRS36B_2wkAQiDRJMiXdvMchTYXK83KfjCIEUZVVE2NnbVJulkwqX-p_-ghTGjRBu7ax0LYQgAGAZME&signature={$signature}&openid=oBYXH6wSvlOQu5TEoC3uwsXoT3g8&sig_method=hmac_sha256";
        //
        // $data = $client->curlGet($url);
        // print_r($data);
    }


    public function actionCheck($code)
    {
        $client = new WechatApi();
        $data = $client->jsCode2session($code);

        if (isset($data['errcode']) && $data['errcode'] != 0) {
            // throw new \yii\base\Exception($data['errmsg']);
            throw new HttpException($data['errcode'], $data['errmsg']);
        }

        $openid = $data['openid'];
        $session_key = $data['session_key'];

        $user = FeUser::findByVxMiniId($openid);
        if ($user) {
            $user->updateAttributes([
                'ext' => json_encode(['min_session_key' => $session_key], JSON_UNESCAPED_UNICODE)
            ]);
            return ResponseDatum::getSuccessDatum($user);
        }
        return ResponseDatum::getSuccessDatum(null);
    }

    public function actionLogRead()
    {
        $id = Yii::$app->request->post('posts_id');

        /** @var \common\models\c2\entity\FeUser $user */
        $user = Yii::$app->user->identity;

        if ($user->updateReadHistory($id)) {
            return ResponseDatum::getSuccessDatum();
        }
        return ResponseDatum::getErrorDatum();
    }

    public function actionReadHistory()
    {

        /** @var \common\models\c2\entity\FeUser $user */
        $user = Yii::$app->user->identity;

        $ids = $user->getReadHistoryIds();
        $searchModel = new PostsSearch();
        $searchModel->read_ids = $ids;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }

}
