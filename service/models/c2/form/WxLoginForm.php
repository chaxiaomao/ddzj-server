<?php

namespace service\models\c2\form;

use common\components\Wechat\WechatApi;
use common\models\c2\statics\RegistrationFromType;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\models\statics\EntityModelStatus;
use service\models\c2\entity\FeUser;
use service\models\LoginForm;
use Yii;
use yii\base\Model;
use common\models\User;
use yii\db\Exception;

/**
 * Signup form
 */
class WxLoginForm extends Model
{
    public $code;
    public $login_method;
    public $mobile_number;
    public $msg;

    public function rules()
    {
        return [
            // username and password are both required
            [['code', 'login_method', 'mobile_number'], 'safe'],
            // rememberMe must be a boolean value
            // ['rememberMe', 'boolean'],
            // password is validated by validatePassword()

        ];
    }

    /**
     * {@inheritdoc}
     */
    // public function rules()
    // {
    //     return [
    //         [['code'], 'required'],
    //     ];
    // }

    public function login()
    {
        if ($this->login_method == 'mobile_number') {
            return $this->loginByMobileNumber();
        }
        if ($this->login_method == 'mini_session') {
            return $this->loginByMiniSession();
        }
        if ($this->login_method == 'login_form') {
            return $this->loginByForm();
        }
        return null;

    }

    public function loginByForm()
    {
        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->login()) {
            $user = $model->getUser();
            $user->updateAttributes([
                'access_token' => \Yii::$app->security->generateRandomString(),
            ]);
            return $user;
        }
        $str = '';
        foreach ($model->errors as $k => $error) {
            $str .= $model->errors[$k][0];
        }
        // throw new \yii\base\Exception($str);
        $this->addError('msg', $str);
        return null;
    }

    public function loginByMobileNumber()
    {
        $client = new WechatApi();
        $mobile_number = $client->getPhoneNumber($this->code);
        if ($mobile_number) {

            $user = FeUser::findOne(['mobile_number' => $mobile_number]);

            if (!$user) {
                $random = \Yii::$app->security->generateRandomString(6);
                $user = new FeUser();
                $user->username = $mobile_number;
                $user->setPassword('12345678');
                $user->generateAuthKey();
                $user->mobile_number = $mobile_number;
                $user->nickname = '用户' . $random;
                $user->registration_from = RegistrationFromType::TYPE_MINI;
                $user->status = EntityModelStatus::STATUS_ACTIVE;
                $user->register_at = date('Y-m-d H:i:s', time());

                if (!$user->save()) {
                    $this->addError('msg', '用户注册出现错误');
                    return null;
                    // throw new \yii\base\Exception($user->errors);
                }

                // $user->bindCode();
                $invite_code = Yii::$app->request->get('invite_code');
                $user->updateAttributes([
                    'registration_by_code' => $invite_code
                ]);
            }

            $user->updateAttributes([
                'access_token' => \Yii::$app->security->generateRandomString(),
            ]);

            return $user;
        }
        $this->addError('msg', '获取手机出现错误');
        return null;
    }

    public function loginByMiniSession()
    {
        $client = new WechatApi();
        $data = $client->jsCode2session($this->code);

        if (isset($data['errcode']) && $data['errcode'] != 0) {
            // throw new \yii\base\Exception($data['errmsg']);
            $this->addError('msg', $data['errmsg']);
            return null;
        }
        // $unionid = $data['unionid'];
        $openid = $data['openid'];
        $session_key = $data['session_key'];

        $this->load(Yii::$app->request->post());

        if ($this->mobile_number) {
            $user = FeUser::findByMobileNumber($this->mobile_number);
            if ($user) {
                // $user->vx_union_id = $unionid;
                // $user->vx_mini_id = $openid;
                // $user->ext = json_encode(['min_session_key' => $session_key], JSON_UNESCAPED_UNICODE);
                // if (!$user->save()) {
                //     // throw new \yii\base\Exception($user->errors);
                //     $this->addError('msg', '用户注册出现错误');
                //     return null;
                // }
                $user->updateAttributes([
                    'vx_mini_id' => $openid,
                    'ext' => json_encode(['min_session_key' => $session_key], JSON_UNESCAPED_UNICODE),
                ]);
            }
            return $user;
        }

        $this->addError('msg', '更新条件不足');

        return null;

        // $user = Yii::$app->user->identity;
        // if (!$user) {
        //     $user = FeUser::find()->where(['vx_mini_id' => $openid])->one();
        // }
        //
        // if (!$user) {
        //     $user = new FeUser();
        //     $user->vx_union_id = $unionid;
        //     $user->username = '用户' . \Yii::$app->security->generateRandomString(6);
        //     $user->status = EntityModelStatus::STATUS_ACTIVE;
        // }

    }


}
