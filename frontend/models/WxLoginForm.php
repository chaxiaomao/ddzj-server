<?php

namespace frontend\models;

use common\models\c2\entity\C2Log;
use frontend\models\c2\entity\FeUser;
use Yii;
use yii\base\Model;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\ServerErrorHttpException;

class WxLoginForm extends Model
{
    public $code;

    public function rules()
    {
        return [
            ['code', 'required', 'message' => '缺少微信登录凭证'],
            ['code', 'string', 'max' => 256, 'message' => '微信登录凭证格式错误'],
        ];
    }

    /** Codex：使用微信一次性凭证确认身份，再向小程序返回平台用户资料。 */
    public function login(): array
    {
        if (!$this->validate()) {
            throw new BadRequestHttpException($this->getFirstError('code'));
        }

        try {
            $session = $this->exchangeCode();
            return FeUser::loginWithWechat($session['openid'], $session['unionid'])->loginProfile();
        } catch (BadRequestHttpException | ForbiddenHttpException $error) {
            throw $error;
        } catch (\Throwable $error) {
            if (!$error instanceof ServerErrorHttpException) {
                C2Log::recordError('user.wx-login', '登录内部错误 ' . get_class($error) . ' #' . (int) $error->getCode());
            }
            throw new ServerErrorHttpException('微信登录暂不可用，请稍后重试');
        }
    }

    protected function exchangeCode(): array
    {
        $appid = Yii::$app->params['wx_appid'] ?? '';
        $secret = Yii::$app->params['wx_app_secret'] ?? '';
        if ($appid === '' || $secret === '') {
            $this->failExchange('缺少微信小程序配置');
        }

        $query = http_build_query([
            'appid' => $appid,
            'secret' => $secret,
            'js_code' => $this->code,
            'grant_type' => 'authorization_code',
        ], '', '&', PHP_QUERY_RFC3986);
        $connection = curl_init('https://api.weixin.qq.com/sns/jscode2session?' . $query);
        if ($connection === false) {
            $this->failExchange('无法初始化微信接口连接');
        }
        try {
            curl_setopt_array($connection, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 6,
            ]);
            $body = curl_exec($connection);
            $networkError = curl_errno($connection);
            $status = (int) curl_getinfo($connection, CURLINFO_HTTP_CODE);
        } finally {
            curl_close($connection);
        }

        if ($body === false || $status !== 200) {
            $this->failExchange("微信接口请求失败 HTTP $status / cURL $networkError");
        }

        $data = json_decode($body, true);
        $errorCode = is_array($data) ? (int) ($data['errcode'] ?? 0) : 0;
        if ($errorCode !== 0) {
            if (in_array($errorCode, [40029, 40163], true)) {
                C2Log::recordError('user.wx-login', "微信拒绝登录凭证，错误码 $errorCode");
                throw new BadRequestHttpException('微信登录凭证已失效，请重试');
            }
            if ($errorCode === 40164) {
                preg_match('/\binvalid ip\s+([0-9a-f:.]+)/i', (string) ($data['errmsg'] ?? ''), $matches);
                $ip = rtrim($matches[1] ?? '', '.');
                $details = filter_var($ip, FILTER_VALIDATE_IP) ? "，出口 IP $ip" : '';
                $this->failExchange('微信拒绝未加入白名单的出口 IP，错误码 40164' . $details);
            }
            $this->failExchange("微信接口返回错误码 $errorCode");
        }

        if (!$this->isWechatIdentifier($data['openid'] ?? null)) {
            $this->failExchange('微信响应缺少有效的 OpenID');
        }

        return [
            'openid' => $data['openid'],
            'unionid' => $this->isWechatIdentifier($data['unionid'] ?? null) ? $data['unionid'] : null,
        ];
    }

    private function isWechatIdentifier($value): bool
    {
        return is_string($value) && preg_match('/\A[A-Za-z0-9_-]{1,128}\z/', $value) === 1;
    }

    private function failExchange(string $message): void
    {
        C2Log::recordError('user.wx-login', $message);
        throw new ServerErrorHttpException('微信登录暂不可用，请稍后重试');
    }
}
