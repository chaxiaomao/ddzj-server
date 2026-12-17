<?php
namespace backend\components\events;

use yii\base\Component;
use yii\web\UserEvent;

class UserLoginEventHandler extends Component
{
    public static function handleUserLogin(UserEvent $event)
    {
        // 在这里执行登录后的操作
        $user = $event->identity; // 获取登录的用户对象
        $user->last_login_at = date('Y-m-d H:i:s');
        $user->last_login_ip = \Yii::$app->request->userIP;
        $user->save();
    }

}