<?php

/**
 * @link http://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license http://www.yiiframework.com/license/
 */

namespace frontend\rest\controllers;

use common\models\c2\entity\FileDownloadLog;
use common\rest\models\c2\statics\OperationResult;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\models\statics\EntityModelStatus;
use frontend\rest\controllers\Controller as BaseController;
use Yii;
use yii\filters\ContentNegotiator;
use yii\filters\RateLimiter;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UnauthorizedHttpException;

/**
 * Controller is the base class for RESTful API controller classes.
 *
 * Controller implements the following steps in a RESTful API request handling cycle:
 *
 * 1. Resolving response format (see [[ContentNegotiator]]);
 * 2. Validating request method (see [[verbs()]]).
 * 3. Authenticating user (see [[\yii\filters\auth\AuthInterface]]);
 * 4. Rate limiting (see [[RateLimiter]]);
 * 5. Formatting response data (see [[serializeData()]]).
 *
 * For more details and usage information on Controller, see the [guide article on rest controllers](guide:rest-controllers).
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class AuthFileController extends \yii\rest\Controller
{

    public function beforeAction($action)
    {
        Yii::$app->response->on(\yii\web\Response::EVENT_BEFORE_SEND, function ($event) {

            /** @var Response $response */
            $response = $event->sender;
            if (!$response->isSuccessful) {
                Yii::$app->response->format = Response::FORMAT_JSON;
                $response->data = ResponseDatum::getErrorDatum(null, [
                    'code' => !empty($response->data['code']) ? $response->data['code'] : OperationResult::ERROR_INTERNAL,
                    'msg' => !empty($response->data['message']) ? $response->data['message'] : "",
                ]);
            }

        });

        // Yii::$app->response->on(\yii\web\Response::EVENT_AFTER_SEND, function ($event) {
        //     Yii::info('save log');
        // });
        return parent::beforeAction($action);
    }

    public function behaviors()
    {
        $config = [

            'contentNegotiator' => [
                'class' => ContentNegotiator::className(),
                'formats' => [
                    'application/json' => Response::FORMAT_JSON,
                    'application/xml' => Response::FORMAT_XML,
                ],
            ],
            'corsFilter' => [
                'class' => \yii\filters\Cors::className(),
                'cors' => [
                    'Origin' => Yii::$app->params['origin'],
                    'Access-Control-Request-Method' => ['*'],
                    'Access-Control-Request-Headers' => ['*'],
                    'Access-Control-Allow-Credentials' => false,
                    'Access-Control-Max-Age' => 3600,
                    'Access-Control-Expose-Headers' => ['Content-Type, Content-Length, Authorization, Accept, X-Requested-With'],
                ]
            ],
            'verbFilter' => [
                'class' => VerbFilter::className(),
                'actions' => $this->verbs(),
            ],
            'rateLimiter' => [
                'class' => RateLimiter::className(),
            ],
        ];
        return ArrayHelper::merge($config, [
            'authenticator' => [
                'class' => \frontend\rest\filters\auth\CompositeAuth::className(),
                'except' => [
                    'login', // 登录不需要Header鉴定
                ],
                'authMethods' => [
                    \frontend\rest\filters\auth\HttpBearerAuth::className(),
                    // \common\rest\filters\auth\QueryParamAuth::className(),
                ],
            ],
        ]);

    }

    public function setAuthUser()
    {
        // $request = Yii::$app->request;
        // $authHeader = $request->getHeaders()->get('Authorization');
        // $user = Yii::$app->user;
        // if ($authHeader !== null && preg_match('/^Bearer\s+(.*?)$/', $authHeader, $matches)) {
        //     $identity = $user->loginByAccessToken($matches[1], get_class($this));
        //     if ($identity != null) {
        //         $user->setIdentity($identity);
        //         return;
        //     }
        // }
        // $user->setIdentity(null);
    }

    public function addDownloadLog($user, $attachment, $memo = '', $status = EntityModelStatus::STATUS_INACTIVE)
    {
        $model = new FileDownloadLog();
        $model->posts_id = $attachment ? $attachment->entity_id : 0;
        $model->uid = $user ? $user->id : 0;
        $model->attachment_id = $attachment ? $attachment->id : 0;
        $model->memo = $memo;
        $model->status = $status;
        $model->save();
    }



}
