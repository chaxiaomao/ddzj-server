<?php

namespace backend\modules\Admin\model;

use cza\base\models\statics\EntityModelStatus;
use Yii;
use yii\base\Model;
use yii\base\UserException;
use yii\web\UnauthorizedHttpException;

/**
 * Login form
 */
class LoginForm extends Model
{
    public $username;
    public $password;
    public $rememberMe = true;

    /** @var BeUser */
    private $_user = false;

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            // username and password are both required
            [['username', 'password'], 'required'],
            // rememberMe must be a boolean value
            ['rememberMe', 'boolean'],
            // password is validated by validatePassword()
            ['password', 'validatePassword'],
        ];
    }

    /**
     * Validates the password.
     * This method serves as the inline validation for password.
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validatePassword($attribute, $params)
    {
        if (!$this->hasErrors()) {
            $user = $this->getUser();
            if (!$user || !$user->validatePassword($this->password)) {
                $this->addError($attribute, 'Incorrect username or password.');
            }
        }
    }

    /**
     * Logs in a user using the provided username and password.
     *
     * @return boolean whether the user is logged in successfully
     */
    public function login()
    {
        // if ($this->validate()) {
        //     // return Yii::$app->getUser()->login($this->getUser(), $this->rememberMe ? 3600 * 24 * 30 : 0);
        //     return Yii::$app->getUser()->login($this->getUser());
        // } else {
        //     return false;
        // }

        if ($this->validate()) {
            if ($this->getUser()) {
                $this->_user->last_login_at = date('Y-m-d H:i:s');
                $this->_user->last_login_ip = \Yii::$app->request->userIP;
                // $this->_user->access_token = \Yii::$app->security->generateRandomString();

                return $this->_user->save();
            }
        }

        return false;
    }

    /**
     * Finds user by [[username]]
     *
     * @return BeUser|null
     */
    public function getUser()
    {
        if ($this->_user === false) {
            $class = Yii::$app->getUser()->identityClass ? : 'mdm\admin\models\User';
            $this->_user = $class::findByUsername($this->username);
            if ($this->_user && $this->_user->status != EntityModelStatus::STATUS_ACTIVE) {
                $this->addError($this->_user->status, 'Account InActive.');
            }
        }

        return $this->_user;
    }
}
