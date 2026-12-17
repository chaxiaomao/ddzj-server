<?php

namespace common\components\Wechat;

use common\helpers\SiteHelper;
use Yii;

class KushWechatApi
{

    public $miniAppid;
    public $miniSecret;
    public $appid;
    public $secret;

    public function __construct()
    {
        // $this->appid = \Yii::$app->params['wechat']['appid'];
        // $this->secret = \Yii::$app->params['wechat']['secret'];
        $this->miniAppid = 'wx270437d9f6c7725f';
        $this->miniSecret = 'e1bf20d2d8155d6e5e8b20962ebb403f';
    }

    public function createSignParams()
    {
        $token = $this->getToken();
        $jsapi_ticket = $this->getJsApiTicket($token);

        $params = [
            'appId' => $this->appid,
            'nonceStr' => '',
            'timestamp' => '',
            'signature' => '',
        ];

        if ($jsapi_ticket) {
            $timestamp = time();
            // $nonceStr = $this->createNonceStr();
            $nonceStr = SiteHelper::generateRandomString(16);
            $http = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
            $url = "$http$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; // 调用JSSDK的页面地址
            // $url = Yii::$app->urlManager->createAbsoluteUrl('');
            $str = "jsapi_ticket={$jsapi_ticket}&noncestr={$nonceStr}&timestamp={$timestamp}&url={$url}";
            $signature = sha1($str);
            return [
                'appId' => $this->appid,
                'timestamp' => $timestamp,
                'nonceStr' => $nonceStr,
                'signature' => $signature,
            ];
        }

        return $params;

    }

    public function getToken()
    {

        $access_token = \Yii::$app->cache->get('access_token');
        if (!empty($access_token)) {
            return $access_token;
        }

        $url = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid={$this->appid}&secret={$this->secret}";

        $data = $this->curlGet($url);

        if (isset($data['access_token'])) {
            \Yii::$app->cache->set('access_token', $data['access_token'], 6600);
            return $data['access_token'];
        }
        return null;

    }

    public function getMiniToken()
    {

        $access_token = \Yii::$app->cache->get('mini_access_token');
        if (!empty($access_token)) {
            return $access_token;
        }

        $url = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid={$this->miniAppid}&secret={$this->miniSecret}";

        $data = $this->curlGet($url);

        if (isset($data['access_token'])) {
            \Yii::$app->cache->set('mini_access_token', $data['access_token'], 6600);
            return $data['access_token'];
        }
        return null;

    }

    public function getJsApiTicket($token)
    {
        $jsapi_ticket = \Yii::$app->cache->get('jsapi_ticket');
        if (!empty($jsapi_ticket)) {
            return $jsapi_ticket;
        }
        $url = "https://api.weixin.qq.com/cgi-bin/ticket/getticket?access_token={$token}&type=jsapi";

        $data = $this->curlGet($url);

        if (isset($data['ticket'])) {
            \Yii::$app->cache->set('jsapi_ticket', $data['ticket'], 6600);
            return $data['ticket'];
        }
        return null;
    }

    public function jsCode2session($code)
    {

        $url = "https://api.weixin.qq.com/sns/jscode2session?js_code={$code}&grant_type=client_credential&appid={$this->miniAppid}&secret={$this->miniSecret}";

        $data = $this->curlGet($url);
        Yii::info($data);

        // if (isset($data['errcode']) && $data['errcode'] == 0) {
        //     return $data;
        // }
        return $data;
    }

    public function getPhoneNumber($code)
    {
        $token = $this->getMiniToken();
        if ($token) {
            $url = "https://api.weixin.qq.com/wxa/business/getuserphonenumber?access_token={$token}";
            $data = $this->curlPost($url, ['code' => $code]);
            if ($data && isset($data['errcode']) && $data['errcode'] == 0) {
                return $data['phone_info']['purePhoneNumber'];
            }
            if ($data && isset($data['errcode']) && $data['errcode'] == 40001) {
                \Yii::$app->cache->delete('mini_access_token');
                $token = $this->getMiniToken();
                $url = "https://api.weixin.qq.com/wxa/business/getuserphonenumber?access_token={$token}";
                $data = $this->curlPost($url, ['code' => $code]);
                if ($data && isset($data['errcode']) && $data['errcode'] == 0) {
                    return $data['phone_info']['purePhoneNumber'];
                }
            }
        }
        return null;
    }

    public function getOauth2($code, $request_domain) {

        // $request_domain = Yii::$app->request->getHostInfo();

        if ($request_domain == 'https://www.zycz.cn') {
            $appid = 'wxdd08c20b64401304';
            $secret = '9d9d5ca2cec4d740a72236d74d4e632e';
        }
        if ($request_domain == 'https://www.zycz.com') {
            $appid = 'wx3157c358faf1c78f';
            $secret = '0950a6365ca1935c37d6178fe517f94d';
        }

        $url = "https://api.weixin.qq.com/sns/oauth2/access_token?appid={$appid}&secret={$secret}&code={$code}&grant_type=authorization_code";

        return $this->curlGet($url);

    }


    public function curlPost($url, $data)
    {

        $jsonData = json_encode($data);

        // 设置 cURL 请求参数
        $ch = curl_init($url); // 设置 API 端点 URL
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST'); // 设置请求方式为 POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData); // 设置 POST 数据
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // 将结果返回而不直接输出
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json', // 声明发送的数据是 JSON 格式
            'Content-Length: ' . strlen($jsonData)) // 设置 Content-Length 头
        );

        // 执行 cURL 请求
        $response = curl_exec($ch);

        // 检查请求是否成功
        if ($response === false) {
            // 处理 cURL 错误
            $error = curl_error($ch);
            // Yii::info('error:');
            // Yii::info($error);
            curl_close($ch);
            return null;
        }

        // 关闭 cURL 资源
        curl_close($ch);

        // Yii::info('success:');
        // Yii::info($response);
        // 处理响应
        return json_decode($response, true);
    }

    public function curlGet($url)
    {
        $headerArray = array("Content-type:application/json;", "Accept:application/json");
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headerArray);
        $output = curl_exec($ch);
        curl_close($ch);
        $output = json_decode($output, true);
        return $output;
    }

}