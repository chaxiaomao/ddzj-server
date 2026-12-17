<?php

namespace service\models;

use common\models\c2\entity\Feedback;
use service\models\c2\entity\FeUser;
use Yii;
use yii\base\Model;

/**
 * Login form
 */
class FeedbackForm extends Feedback
{
    public $username;
    public $mobile_number;
    public $content;


    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            // username and password are both required
            [['username', 'mobile_number', 'content'], 'required'],
            // rememberMe must be a boolean value
            // ['rememberMe', 'boolean'],
            // password is validated by validatePassword()

        ];
    }


}
