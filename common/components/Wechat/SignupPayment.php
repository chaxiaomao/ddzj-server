<?php

namespace common\components\Wechat;

use Yii;
use yii\web\BadRequestHttpException;
use yii\web\ServerErrorHttpException;

/** Codex：使用商户 API V2 密钥签名、验签，并以 XML 调用微信支付。 */
class SignupPayment
{
    const SIGN_TYPE = 'HMAC-SHA256';
    private $key;
    public $appId;
    public $merchant;

    public function __construct(bool $officialAccount = false)
    {
        $params = Yii::$app->params;
        $this->appId = (string) ($params[$officialAccount ? 'gzh_appid' : 'wx_appid'] ?? '');
        $this->merchant = (string) ($params['merch_id'] ?? '');
        $this->key = (string) ($params['wx_pay_api_v2_key'] ?? $params['merch_key'] ?? getenv('WX_PAY_API_V2_KEY'));
        if ($this->key === '' && (string) ($params['wechat']['merchantId'] ?? '') === $this->merchant) {
            $this->key = (string) ($params['wechat']['merchantKey'] ?? '');
        }
        if ($this->appId === '' || !ctype_digit($this->merchant) || strlen($this->key) !== 32) {
            throw new ServerErrorHttpException('微信支付 V2 商户配置缺少有效的 API 密钥');
        }
    }

    public function notifyUrl(): string
    {
        $url = trim((string) (Yii::$app->params['wx_pay_notify_url'] ?? getenv('WX_PAY_NOTIFY_URL')));
        // if (!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https'
        //     || parse_url($url, PHP_URL_QUERY) !== null || parse_url($url, PHP_URL_FRAGMENT) !== null
        //     || parse_url($url, PHP_URL_USER) !== null) {
        //     throw new ServerErrorHttpException('请配置微信支付 V2 公网 HTTPS 通知地址');
        // }
        return $url;
    }

    public function unifiedOrder(array $payload): array
    {
        return $this->send('/pay/unifiedorder', $payload);
    }

    public function queryOrder(string $orderId): array
    {
        return $this->send('/pay/orderquery', ['out_trade_no' => $orderId]);
    }

    public function closeOrder(string $orderId): array
    {
        return $this->send('/pay/closeorder', ['out_trade_no' => $orderId]);
    }

    /** Codex：生成小程序 V2 JSAPI 支付签名。 */
    public function paymentConfig(string $prepayId): array
    {
        $fields = [
            'appId' => $this->appId,
            'timeStamp' => (string) time(),
            'nonceStr' => bin2hex(random_bytes(16)),
            'package' => 'prepay_id=' . $prepayId,
            'signType' => self::SIGN_TYPE,
        ];
        return $fields + ['paySign' => $this->sign($fields, self::SIGN_TYPE)];
    }

    /** Codex：按通知中的 AppID 选择候选配置，仍由 notification 验签并核对商户。 */
    public static function forNotification(string $body): self
    {
        $appId = self::decodeXml($body)['appid'] ?? '';
        $officialAppId = (string) (Yii::$app->params['gzh_appid'] ?? '');
        return new self($officialAppId !== '' && $appId === $officialAppId);
    }

    /** Codex：支付结果通知包含明文 XML，仅处理已通过商户密钥验签的成功结果。 */
    public function notification(string $body): array
    {
        $fields = self::decodeXml($body);
        if (!$this->verify($fields) || !$this->matchesMerchant($fields)
            || ($fields['return_code'] ?? '') !== 'SUCCESS' || ($fields['result_code'] ?? '') !== 'SUCCESS') {
            throw new BadRequestHttpException('微信支付通知签名或结果无效');
        }
        return $fields + ['trade_state' => 'SUCCESS'];
    }

    public static function acknowledgement(bool $success): string
    {
        return self::encodeXml([
            'return_code' => $success ? 'SUCCESS' : 'FAIL',
            'return_msg' => $success ? 'OK' : 'Notification processing failed',
        ]);
    }

    /** Codex：V2 证书发现用于部署校验和需要双向 TLS 的接口。 */
    public static function findMerchantCredentials(string $merchant): array
    {
        $path = Yii::getAlias('@frontend/web/uploads/wxpaycert');
        $certificates = [];
        if (is_dir($path)) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->getFilename() !== 'apiclient_cert.pem' || !$file->isReadable() || $file->isLink()) {
                    continue;
                }
                $keyPath = $file->getPath() . '/apiclient_key.pem';
                if (!is_readable($keyPath) || is_link($keyPath)) {
                    continue;
                }
                $cert = @openssl_x509_read(file_get_contents($file->getPathname()));
                $key = @openssl_pkey_get_private(file_get_contents($keyPath));
                $info = $cert ? openssl_x509_parse($cert) : [];
                $serial = $info['serialNumberHex'] ?? '';
                if (($info['subject']['CN'] ?? '') !== $merchant || !ctype_xdigit($serial) || !$key
                    || ($info['validFrom_time_t'] ?? PHP_INT_MAX) > time() || ($info['validTo_time_t'] ?? 0) <= time()
                    || !openssl_x509_check_private_key($cert, $key)) {
                    continue;
                }
                $certificates[$info['validFrom_time_t'] . ':' . $serial] = [
                    'cert' => $file->getPathname(), 'key' => $keyPath,
                ];
            }
        }
        if (!$certificates) {
            throw new ServerErrorHttpException('未找到此商户的有效微信支付证书');
        }
        krsort($certificates, SORT_STRING);
        return reset($certificates);
    }

    /** Codex：仅签名并发送业务字段。只有经过验签且商户匹配的结果可改订单状态。 */
    private function send(string $path, array $payload): array
    {
        $fields = [
            'appid' => $this->appId,
            'mch_id' => $this->merchant,
            'nonce_str' => bin2hex(random_bytes(16)),
            'sign_type' => self::SIGN_TYPE,
        ] + $payload;
        $fields['sign'] = $this->sign($fields, self::SIGN_TYPE);
        $connection = curl_init('https://api.mch.weixin.qq.com' . $path);
        curl_setopt_array($connection, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => self::encodeXml($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_HTTPHEADER => ['Content-Type: text/xml; charset=utf-8', 'Accept: text/xml'],
        ]);
        try {
            $body = curl_exec($connection);
            $status = (int) curl_getinfo($connection, CURLINFO_HTTP_CODE);
        } finally {
            curl_close($connection);
        }
        if ($status !== 200 || !is_string($body)) {
            throw new ServerErrorHttpException('微信支付 V2 连接失败，请稍后重试');
        }
        try {
            $response = self::decodeXml($body);
        } catch (BadRequestHttpException $error) {
            throw new ServerErrorHttpException('微信支付 V2 响应格式异常');
        }

        $verified = $this->verify($response) && $this->matchesMerchant($response);
        if (!empty($response['sign']) && !$verified) {
            throw new ServerErrorHttpException('微信支付 V2 响应签名无效');
        }
        if (($response['return_code'] ?? '') === 'SUCCESS' && ($response['result_code'] ?? '') === 'SUCCESS' && !$verified) {
            throw new ServerErrorHttpException('微信支付 V2 成功响应缺少有效签名');
        }
        return [$response, $verified];
    }

    private function matchesMerchant(array $fields): bool
    {
        return ($fields['appid'] ?? '') === $this->appId && ($fields['mch_id'] ?? '') === $this->merchant;
    }

    private function sign(array $fields, string $type): string
    {
        unset($fields['sign']);
        ksort($fields, SORT_STRING);
        $pairs = [];
        foreach ($fields as $field => $value) {
            if ($value !== '') {
                $pairs[] = $field . '=' . $value;
            }
        }
        $message = implode('&', $pairs) . '&key=' . $this->key;
        $hash = $type === self::SIGN_TYPE ? hash_hmac('sha256', $message, $this->key) : md5($message);
        return strtoupper($hash);
    }

    private function verify(array $fields): bool
    {
        $signature = $fields['sign'] ?? '';
        if (!ctype_xdigit($signature)) {
            return false;
        }
        $type = $fields['sign_type'] ?? (strlen($signature) === 64 ? self::SIGN_TYPE : 'MD5');
        return in_array($type, [self::SIGN_TYPE, 'MD5'], true)
            && hash_equals($this->sign($fields, $type), strtoupper($signature));
    }

    private static function encodeXml(array $fields): string
    {
        $xml = '<xml>';
        foreach ($fields as $field => $value) {
            $xml .= '<' . $field . '>' . htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                . '</' . $field . '>';
        }
        return $xml . '</xml>';
    }

    private static function decodeXml(string $body): array
    {
        $document = new \DOMDocument();
        if ($body === '' || strlen($body) > 65536 || preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i', $body)
            || !@$document->loadXML($body, LIBXML_NONET)
            || $document->doctype !== null || $document->documentElement->tagName !== 'xml') {
            throw new BadRequestHttpException('微信支付 XML 格式无效');
        }
        $fields = [];
        foreach ($document->documentElement->childNodes as $element) {
            if ($element->nodeType === XML_TEXT_NODE && trim($element->textContent) === '') {
                continue;
            }
            if (!$element instanceof \DOMElement || !preg_match('/^[A-Za-z0-9_]+$/D', $element->tagName)
                || isset($fields[$element->tagName]) || $element->hasAttributes()) {
                throw new BadRequestHttpException('微信支付 XML 字段无效');
            }
            foreach ($element->childNodes as $child) {
                if (!in_array($child->nodeType, [XML_TEXT_NODE, XML_CDATA_SECTION_NODE], true)) {
                    throw new BadRequestHttpException('微信支付 XML 字段格式无效');
                }
            }
            $fields[$element->tagName] = $element->textContent;
        }
        return $fields;
    }
}
