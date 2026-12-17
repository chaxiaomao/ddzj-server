<?php

/**
 * @link http://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license http://www.yiiframework.com/license/
 */

namespace frontend\rest\filters\auth;

use Yii;
use yii\filters\auth\HttpBearerAuth as BaseModel;
use common\rest\models\c2\statics\OperationResult;
use yii\web\HttpException;
use yii\web\IdentityInterface;
use yii\web\UnauthorizedHttpException;

/**
 * HttpBearerAuth is an action filter that supports the authentication method based on HTTP Bearer token.
 *
 * You may use HttpBearerAuth by attaching it as a behavior to a controller or module, like the following:
 *
 * ```php
 * public function behaviors()
 * {
 *     return [
 *         'bearerAuth' => [
 *             'class' => \yii\filters\auth\HttpBearerAuth::className(),
 *         ],
 *     ];
 * }
 * ```
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class HttpBearerAuth extends BaseModel {

    /**
     * @var string the HTTP authentication realm
     */
    public $realm = 'api';

    public $checkMobileNumberList = [
        // 'api/v1/user/account/bind-mobile-number',
        'api/v1/vip/posts/project-bidding/upload',
        'api/v1/vip/default/pay-code',
        'api/v1/vip/unlock-posts/pay-code',
        '/api/v1/user/account/certificate-company',
        'api/v1/user/auth/find-password',
        '/api/v1/user/posts-preference/edit',
        'api/v1/posts/engineering/join',
        'api/v1/posts/engineering/upload',
    ];

    /**
     * @inheritdoc
     */
    public function authenticate($user, $request, $response) {
        $authHeader = $request->getHeaders()->get('Authorization');
        if ($authHeader !== null && preg_match('/^Bearer\s+(.*?)$/', $authHeader, $matches)) {
            // // $identity = $user->loginByAccessToken($matches[1], get_class($this));
            // /* @var $class IdentityInterface */
            // $class = $user->identityClass;
            //
            // return $class::findIdentityByAccessToken($matches[1], get_class($this));

            $identity = $user->loginByAccessToken($matches[1], get_class($this));
            if ($identity === null) {
                $this->handleFailure($response);
            }

            /// authenticate user mobile number
            if (in_array($request->getPathInfo(), $this->checkMobileNumberList)) {
                if (empty($user->identity->mobile_number) && empty($user->identity->email)) {
                    throw new HttpException(OperationResult::ERROR_402, Yii::t('app.c2', 'Mobile number empty.'));
                }
            }

            $user->setIdentity($identity);

            return $identity;
        }

        return null;
    }

    /**
     * @inheritdoc
     */
    public function challenge($response) {
        $response->getHeaders()->set('WWW-Authenticate', "Bearer realm=\"{$this->realm}\"");
    }

    /**
     * @inheritdoc
     */
    public function handleFailure($response) {
        throw new UnauthorizedHttpException(Yii::t("app.c2", 'Your request was made with invalid credentials.'), OperationResult::ERROR_401);
    }

}
