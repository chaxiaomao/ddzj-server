<?php

namespace frontend\models\c2\entity;

use cza\base\models\statics\EntityModelStatus;
use Yii;
use yii\db\IntegrityException;
use yii\web\ForbiddenHttpException;

class FeUser extends \common\models\c2\entity\FeUser
{
    /** Codex：按微信身份复用用户，唯一约束处理并发注册与随机用户名冲突。 */
    public static function loginWithWechat(string $openid, ?string $unionid): self
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $user = static::findOne(['wx_openid' => $openid]);
            if ($user) {
                $user->recordWechatLogin($unionid);
                return $user;
            }

            $user = new static();
            $user->username = self::generateUsername();
            $user->display_name = '微信用户';
            $user->status = EntityModelStatus::STATUS_ACTIVE;
            $user->wx_openid = $openid;
            $user->wx_unionid = $unionid;
            $user->auth_key = Yii::$app->security->generateRandomString();
            $user->access_token = Yii::$app->security->generateRandomString(48);
            $user->registered_at = $user->last_login_at = date('Y-m-d H:i:s');
            $user->registration_ip = $user->last_login_ip = Yii::$app->request->userIP;

            try {
                if (!$user->insert(false)) {
                    throw new \RuntimeException('Unable to save the WeChat account');
                }
                return $user;
            } catch (IntegrityException $error) {
                if ((int) ($error->errorInfo[1] ?? 0) !== 1062 || $attempt === 4) {
                    throw $error;
                }
            }
        }

        throw new \LogicException('WeChat account registration retry exhausted');
    }

    /** Codex：返回小程序所需字段，身份标识与内部凭据留在服务端。 */
    public function loginProfile(): array
    {
        return $this->getAttributes(['username', 'access_token', 'mobile_number', 'avatar', 'display_name']);
    }

    private function recordWechatLogin(?string $unionid): void
    {
        if ((int) $this->status !== EntityModelStatus::STATUS_ACTIVE) {
            throw new ForbiddenHttpException('该账号当前不可用');
        }

        if (!$this->access_token) {
            self::updateAll(
                ['access_token' => Yii::$app->security->generateRandomString(48)],
                ['and', ['id' => $this->id, 'status' => EntityModelStatus::STATUS_ACTIVE],
                    ['or', ['access_token' => null], ['access_token' => '']]]
            );
            if (!$this->refresh() || (int) $this->status !== EntityModelStatus::STATUS_ACTIVE) {
                throw new ForbiddenHttpException('该账号当前不可用');
            }
        }

        $this->last_login_at = date('Y-m-d H:i:s');
        $this->last_login_ip = Yii::$app->request->userIP;
        if ($unionid !== null) {
            $this->wx_unionid = $unionid;
        }
        if ($this->update(false) === false) {
            throw new \RuntimeException('Unable to update the WeChat account');
        }
    }

    private static function generateUsername(): string
    {
        $alphabet = 'abcdefghijklmnopqrstuvwxyz0123456789';
        do {
            $username = '';
            for ($index = 0; $index < 6; $index++) {
                $username .= $alphabet[random_int(0, 35)];
            }
        } while (!preg_match('/[a-z]/', $username) || !preg_match('/[0-9]/', $username));

        return $username;
    }
}
