<?php

/**
 * @link http://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license http://www.yiiframework.com/license/
 */

namespace common\rest\controllers;

use common\rest\models\c2\statics\OperationResult;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use yii\base\Model;
use yii\db\ActiveRecord;
use yii\rest\Controller as BaseController;
use yii\filters\ContentNegotiator;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\filters\RateLimiter;
use yii\filters\Cors;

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
class Controller extends BaseController
{

    public $serializer = [
        'class' => 'common\rest\components\Serializer',
        'collectionEnvelope' => 'data',
    ];

    public function beforeAction($action)
    {
        Yii::$app->response->on(\yii\web\Response::EVENT_BEFORE_SEND, function ($event) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $response = $event->sender;
            if (!$response->isSuccessful) {
                $response->data = ResponseDatum::getErrorDatum(null, [
                    'code' => !empty($response->data['code']) ? $response->data['code'] : OperationResult::ERROR_INTERNAL,
                    'msg' => !empty($response->data['message']) ? $response->data['message'] : "",
                ]);
            }
        });
        return parent::beforeAction($action);
    }

    public function behaviors()
    {
        return [
            'contentNegotiator' => [
                'class' => ContentNegotiator::className(),
                'formats' => [
                    'application/json' => Response::FORMAT_JSON,
                    'application/xml' => Response::FORMAT_XML,
                ],
            ],
            // [
            //     'class' => Cors::className(),
            //     'cors' => [
            //         'Origin' => ['http://qczh.xiuyiwenhua.com', 'http://localhost:5056', 'http://test.xiuyiwenhua.com', 'http://fe.qianchuzihua.dev'],
            //         'Access-Control-Allow-Origin' => ['*'],
            //         'Access-Control-Request-Method' => ['*'],
            //         'Access-Control-Request-Headers' => ['*'],
            //         'Access-Control-Allow-Credentials' => true,
            //         'Access-Control-Max-Age' => 3600,
            //         'Access-Control-Expose-Header' => ['X-Pagination-Current-Page'],
            //     ],
            // ],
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
    }

    /**
     * inherit
     * @param type $id
     * @return Model
     */
    protected function findModel($id)
    {
        return null;
    }

    /**
     *
     * @param type $id
     * @param type $allowReturnNew
     * @return ActiveRecord
     * @throws NotFoundHttpException
     */
    public function retrieveModel($id = null, $allowReturnNew = true)
    {
        // if (!is_null($id) && $id != '') {
        if (!empty($id) && $id != '') {
            $model = $this->findModel($id);
        } elseif (!$allowReturnNew) {
            throw new NotFoundHttpException('The requested page does not exist.');
        } else {
            $model = new $this->modelClass;
            $model->loadDefaultValues();
        }
        return $model;
    }

    public function actionMultipleDelete() {
        $ids = explode(',', Yii::$app->request->post('ids', []));
        $model = $this->retrieveModel();
        if ($model->multipleDeleteByIds($ids)) {
            return ResponseDatum::getSuccessDatum(null, ['message' => Yii::t('cza', 'Operation completed successfully!')]);
        } else {
            return  ResponseDatum::getErrorDatum(null, ['message' => Yii::t('cza', 'Error: operation can not finish!!')]);
        }
    }

    public function actionDelete($id)
    {
        if ($this->findModel($id)->delete()) {
            return ResponseDatum::getSuccessDatum(null, ['message' => Yii::t('cza', 'Operation completed successfully!')]);
        } else {
            return  ResponseDatum::getErrorDatum(null, ['message' => Yii::t('cza', 'Error: operation can not finish!!')]);
        }
    }

    //https://github.com/yiisoft/yii2/issues/16745
    // public function afterAction($action, $result)
    // {
    //     $actionUid = $action->getUniqueId();
    //     return parent::afterAction($action, $result); // TODO: Change the autogenerated stub
    // }

}
