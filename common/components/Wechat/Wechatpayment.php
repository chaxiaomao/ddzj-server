<?php

namespace common\components\Wechat;

use common\helpers\SiteHelper;
use common\models\c2\entity\FeUser;
use common\models\c2\entity\FeUserConfig;
use common\models\c2\entity\VipOrder;
use common\models\c2\statics\FeUserConfigCode;
use Yii;
use WeChatPay\Builder;
use WeChatPay\Crypto\Rsa;
use WeChatPay\Util\PemUtil;

class Wechatpayment
{

    public $miniAppid;
    public $appid;
    public $merchantAppid;
    public $secret;
    public $merchantId;
    public $merchantKey;
    public $merchantCertificateSerial;
    public $notifyUrl = FRONTEND_BASE_URL . '/notify/wxpayment';

    private static $instance;

    public static function getInstance()
    {
        // Check is $_instance has been set
        if(!isset(self::$instance))
        {
            // Creates sets object to instance
            self::$instance = new Wechatpayment();
        }
        // Returns the instance
        return self::$instance;
    }

    public function __construct()
    {
        $this->appid = \Yii::$app->params['wechat']['appid'];
        $this->merchantAppid = \Yii::$app->params['wechat']['merchantAppid'];
        $this->secret = \Yii::$app->params['wechat']['secret'];
        $this->merchantId = \Yii::$app->params['wechat']['merchantId'];
        $this->merchantKey = \Yii::$app->params['wechat']['merchantKey'];
        $this->merchantCertificateSerial = \Yii::$app->params['wechat']['merchantCertificateSerial'];
        $this->miniAppid = \Yii::$app->params['wechat']['miniAppid'];
    }

    public function initClient()
    {
        // 设置参数

        // 商户号
        $merchantId = $this->merchantId;

        // 从本地文件中加载「商户API私钥」，「商户API私钥」会用来生成请求的签名
        $merchantPrivateKeyFilePath = 'file://' . Yii::getAlias('@frontend') . "/web/uploads/{$this->merchantId}/apiclient_key.pem";
        $merchantPrivateKeyInstance = Rsa::from($merchantPrivateKeyFilePath, Rsa::KEY_TYPE_PRIVATE);

        // 「商户API证书」的「证书序列号」
        $merchantCertificateSerial = $this->merchantCertificateSerial;

        // 从本地文件中加载「微信支付平台证书」，用来验证微信支付应答的签名
        // $platformCertificateFilePath = 'file://' . Yii::getAlias('@frontend') . "/web/uploads/{$this->merchantId}/apiclient_cert.pem";
        $platformCertificateFilePath = 'file://' . Yii::getAlias('@frontend') . "/web/uploads/{$this->merchantId}/ca-certificates.crt";
        $platformPublicKeyInstance = Rsa::from($platformCertificateFilePath, Rsa::KEY_TYPE_PUBLIC);

        // 从「微信支付平台证书」中获取「证书序列号」
        $platformCertificateSerial = PemUtil::parseCertificateSerialNo($platformCertificateFilePath);

        // 构造一个 APIv3 客户端实例
        return Builder::factory([
            'mchid' => $merchantId,
            'serial' => $merchantCertificateSerial,
            'privateKey' => $merchantPrivateKeyInstance,
            'certs' => [
                $platformCertificateSerial => $platformPublicKeyInstance,
            ],
        ]);
    }

    /**
     * @param $user FeUser
     * @param $order VipOrder
     * @return \Psr\Http\Message\StreamInterface
     */
    public function createMiniOrder($user, $order)
    {

        $appid = $this->merchantAppid;
        $openid = $user->vx_mini_id;

        $yjConfig = FeUserConfig::findOne([
            'code' => FeUserConfigCode::YJ_MINI_OPENID,
            'uid' => $user->id,
        ]);

        if ($yjConfig) {
            $openid = $yjConfig->value;
            $appid = 'wx0769e1a4aa1ebcb0';
        }

        try {
            $instance = $this->initClient();
            $resp = $instance
                ->chain('v3/pay/transactions/jsapi')
                ->post(['json' => [
                    'mchid' => $this->merchantId,
                    'appid' => $appid,
                    'description' => '中亚采招网会员',
                    'out_trade_no' => $order->order_no,
                    'notify_url' => $this->notifyUrl,
                    'amount' => [
                        'total' => intval($order->pay_amount) * 100,
                        // 'total' => 100,
                        'currency' => 'CNY'
                    ],
                    'payer' => [
                        'openid' => $openid,
                    ],
                    // 'goods_detail' => [
                    //     'merchant_goods_id' => Yii::$app->security->generateRandomString(12),
                    //     'quantity' => 1,
                    //     'unit_price' => intval($order->pay_amount) * 100,
                    // ],
                ]]);

            //// 逼坑的玩意
            // print_r(json_decode($resp->getBody()->getContents()));
            // return json_decode($resp->getBody()->getContents());
            return json_decode(json_encode(json_decode($resp->getBody()->getContents())), true);
        } catch (\Exception $e) {
            Yii::error($e->getMessage());
        }
        return null;
    }

    public function requestPayment($prepay_id)
    {
        date_default_timezone_set('Asia/Shanghai');
        $timestamp = time();
        // $nonceStr = $this->createNonceStr();
        $nonceStr = SiteHelper::generateRandomString();

        $filepath = Yii::getAlias('@frontend') . "/web/uploads/{$this->merchantId}/apiclient_key.pem";
        $private_key = openssl_get_privatekey(file_get_contents($filepath));

        $message = $this->miniAppid . "\n" .
            $timestamp . "\n" .
            $nonceStr . "\n" .
            "prepay_id={$prepay_id}" . "\n";

        openssl_sign($message, $raw_sign, $private_key, 'sha256WithRSAEncryption');

        return [
            'timeStamp' => $timestamp,
            'nonceStr' => $nonceStr,
            'package' => "prepay_id={$prepay_id}",
            'signType' => 'RSA',
            'paySign' => base64_encode($raw_sign)
        ];
    }

    ///"appid": "wx499********7c70e", // 应用ID（AppID）
    // "partnerid": "148*****52", // 商户号（PartnerID）
    // "prepayid": "wx202254********************fbe90000", // 预支付交易会话ID
    // "package": "Sign=WXPay", // 固定值
    // "noncestr": "c5sEwbaNPiXAF3iv", // 随机字符串
    // "timestamp": 1597935292, // 时间戳（单位：秒）
    // "sign": "A842B45937F6EFF60DEC7A2EAA52D5A0" // 签名，这里用的 MD5 签名
    // public function requestUniPayment($prepay_id)
    // {
    //     $nonceStr = SiteHelper::generateRandomString(16);
    //     $timestamp = time();
    //     $ss = "appid={$this->miniAppid}&package=Sign=WXPay&partnerid={$this->merchantId}&prepayid={$prepay_id}&timestamp={$timestamp}&noncestr={$nonceStr}";
    //
    //     // 按照参数名ASCII字典序排序
    //     $params = explode('&', $ss);
    //     sort($params);
    //     $stringA = implode('&', $params);
    //     // 拼接API密钥
    //     $stringSignTemp = $stringA . "&key={$this->merchantKey}";
    //     // 计算MD5签名
    //     $sign = strtoupper(md5($stringSignTemp));
    //
    //     $message = [
    //         'appid' => $this->miniAppid,
    //         'partnerid' => $this->merchantId,
    //         'prepayid' => $prepay_id,
    //         'package' => 'Sign=WXPay',
    //         'noncestr' => $nonceStr,
    //         'timestamp' => $timestamp,
    //         'sign' => $sign,
    //     ];
    //     return $message;
    // }


    public function downloadCerts()
    {

        $instance = $this->initClient();

        // 发送请求
        $resp = $instance->chain('v3/certificates')->get(
            ['debug' => true] // 调试模式，https://docs.guzzlephp.org/en/stable/request-options.html#debug
        );
        echo $resp->getBody(), PHP_EOL;
    }

    /**
     * @param $order VipOrder
     * @return \Psr\Http\Message\StreamInterface|null
     */
    public function requestPaymentCode($order)
    {
        // $instance = $this->initClient();
        // $resp = $instance
        //     ->chain('v3/pay/transactions/native')
        //     ->post(['json' => [
        //         'mchid' => $this->merchantId,
        //         'out_trade_no' => $order->order_no,
        //         'appid' => $this->merchantAppid,
        //         'description' => '中亚采招网会员',
        //         'notify_url' => $this->notifyUrl,
        //         'amount' => [
        //             'total' => intval($order->pay_amount) * 100,
        //             'currency' => 'CNY'
        //         ],
        //     ]]);
        //
        // Yii::info($resp);
        // return null;
        try {
            $instance = $this->initClient();
            $resp = $instance
                ->chain('v3/pay/transactions/native')
                ->post(['json' => [
                    'mchid' => $this->merchantId,
                    'out_trade_no' => $order->order_no,
                    'appid' => $this->merchantAppid,
                    'description' => '中亚采招网会员',
                    'notify_url' => $this->notifyUrl,
                    'amount' => [
                        'total' => intval($order->pay_amount) * 100,
                        'currency' => 'CNY'
                    ],
                ]]);

            return $resp->getBody();
        } catch (\Exception $e) {
            Yii::error($e->getMessage());
            // 进行错误处理
            // echo $e->getMessage(), PHP_EOL;
            // if ($e instanceof \GuzzleHttp\Exception\RequestException && $e->hasResponse()) {
            //     $r = $e->getResponse();
            //     echo $r->getStatusCode() . ' ' . $r->getReasonPhrase(), PHP_EOL;
            //     echo $r->getBody(), PHP_EOL, PHP_EOL, PHP_EOL;
            // }
            // echo $e->getTraceAsString(), PHP_EOL;
        }
        return null;
    }

    /**
     * 	{"amount":{"currency":"CNY","payer_currency":"CNY","payer_total":1,"total":1},"appid":"wxd977338a00ef037d","attach":"","bank_type":"OTHERS","mchid":"1668413851","out_trade_no":"2243448400000008","payer":{"openid":"oBYXH6439NnjwD80Y8HHwOu6vV9M"},"promotion_detail":[],"success_time":"2024-03-01T22:44:07+08:00","trade_state":"SUCCESS","trade_state_desc":"支付成功","trade_type":"NATIVE","transaction_id":"4200002151202403017308674650"}
     * @param $order VipOrder
     * @return \Psr\Http\Message\StreamInterface|null
     */
    public function searchOrder($order_no)
    {
        // $instance = $this->initClient();
        // $resp = $instance
        //     ->chain('v3/pay/transactions/out-trade-no/2243448400000008?mchid=1668413851')
        //     ->get();
        // print_r($resp->getBody());

        try {
            $instance = $this->initClient();
            $resp = $instance
                ->chain("v3/pay/transactions/out-trade-no/{$order_no}?mchid={$this->merchantId}")
                ->get();
            // print_r($resp->getBody());
            return $resp->getBody();
        } catch (\Exception $e) {
            Yii::error($e->getMessage());
            // 进行错误处理
            // echo $e->getMessage(), PHP_EOL;
            // if ($e instanceof \GuzzleHttp\Exception\RequestException && $e->hasResponse()) {
            //     $r = $e->getResponse();
            //     echo $r->getStatusCode() . ' ' . $r->getReasonPhrase(), PHP_EOL;
            //     echo $r->getBody(), PHP_EOL, PHP_EOL, PHP_EOL;
            // }
            // echo $e->getTraceAsString(), PHP_EOL;
        }
        return null;
    }
}