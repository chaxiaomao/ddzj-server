<?php

namespace frontend\models;

use frontend\models\c2\entity\FeUser;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\ServerErrorHttpException;

/** Codex：公众号网页授权和 JS-SDK 只使用服务端的公众号凭据。 */
final class OfficialWechat
{
    public static function begin($url): array
    {
        $callback = self::pageUrl($url, true);
        $state = bin2hex(random_bytes(24));
        if (!Yii::$app->cache->set(['wechat-h5-oauth', $state], true, 600)) {
            throw new ServerErrorHttpException('微信授权暂不可用');
        }
        $query = http_build_query([
            'appid' => self::appId(), 'redirect_uri' => $callback, 'response_type' => 'code',
            'scope' => 'snsapi_userinfo', 'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
        return ['state' => $state, 'url' => 'https://open.weixin.qq.com/connect/oauth2/authorize?' . $query . '#wechat_redirect'];
    }

    public static function login($code, $state): array
    {
        if (!is_string($code) || !preg_match('/^[A-Za-z0-9_-]{1,256}$/D', $code)
            || !is_string($state) || !preg_match('/^[a-f0-9]{48}$/D', $state)) {
            throw new BadRequestHttpException('微信授权已失效，请重新登录');
        }
        $stateKey = ['wechat-h5-oauth', $state];
        if (!Yii::$app->cache->get($stateKey) || !Yii::$app->cache->delete($stateKey)) {
            throw new BadRequestHttpException('微信授权已失效，请重新登录');
        }

        $credentials = self::get('/sns/oauth2/access_token', [
            'appid' => self::appId(), 'secret' => self::secret(), 'code' => $code, 'grant_type' => 'authorization_code',
        ]);
        $openid = self::identity($credentials['openid'] ?? null);
        if ($openid === null || empty($credentials['access_token'])) {
            throw new ServerErrorHttpException('未取得公众号用户身份');
        }
        $info = self::get('/sns/userinfo', ['access_token' => $credentials['access_token'], 'openid' => $openid, 'lang' => 'zh_CN']);
        if (($info['openid'] ?? null) !== $openid) {
            throw new ServerErrorHttpException('公众号用户资料与授权身份不符');
        }
        $unionid = self::identity($info['unionid'] ?? $credentials['unionid'] ?? null);
        $nickname = is_string($info['nickname'] ?? null) ? trim($info['nickname']) : '';
        $avatarUrl = $info['headimgurl'] ?? '';
        $avatar = is_string($avatarUrl) && strlen($avatarUrl) <= 255 && strpos($avatarUrl, 'https://') === 0
            && filter_var($avatarUrl, FILTER_VALIDATE_URL) ? $avatarUrl : null;
        return FeUser::loginWithOfficialWechat($openid, $unionid, $nickname, $avatar)->loginProfile();
    }

    public static function signature($url): array
    {
        $page = self::pageUrl($url, false);
        $appId = self::appId();
        $cache = Yii::$app->cache;
        $ticket = $cache->getOrSet(['wechat-h5-ticket', $appId], static function () use ($cache, $appId) {
            $token = $cache->getOrSet(['wechat-h5-token', $appId], static function () use ($appId) {
                $data = self::get('/cgi-bin/token', ['grant_type' => 'client_credential', 'appid' => $appId, 'secret' => self::secret()]);
                if (empty($data['access_token'])) throw new ServerErrorHttpException('未取得公众号接口凭据');
                return $data['access_token'];
            }, 6900);
            $data = self::get('/cgi-bin/ticket/getticket', ['access_token' => $token, 'type' => 'jsapi']);
            if (empty($data['ticket'])) throw new ServerErrorHttpException('未取得微信网页接口凭据');
            return $data['ticket'];
        }, 6900);
        $timestamp = time();
        $nonceStr = bin2hex(random_bytes(16));
        $signature = sha1("jsapi_ticket=$ticket&noncestr=$nonceStr&timestamp=$timestamp&url=$page");
        return compact('appId', 'timestamp', 'nonceStr', 'signature');
    }

    private static function pageUrl($url, bool $callback): string
    {
        $base = Yii::$app->params['gzh_h5_url'] ?? getenv('GZH_H5_URL');
        if (!is_string($base) || !preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?/(?:[^?#\s]*/)?$~D', $base)) {
            throw new ServerErrorHttpException('请配置公众号 H5 HTTPS 入口');
        }
        if (!is_string($url) || strlen($url) > 2048 || preg_match('/[#\s]/', $url)
            || ($callback ? $url !== $base : ($url !== $base && strpos($url, $base . '?') !== 0))) {
            throw new BadRequestHttpException('微信网页地址无效');
        }
        return $url;
    }

    private static function appId(): string
    {
        $appid = Yii::$app->params['gzh_appid'] ?? '';
        if (!is_string($appid) || !preg_match('/^wx[a-zA-Z0-9]+$/D', $appid)) {
            throw new ServerErrorHttpException('缺少公众号 AppID');
        }
        return $appid;
    }

    private static function secret(): string
    {
        $secret = Yii::$app->params['gzh_app_secret'] ?? '';
        if (!is_string($secret) || $secret === '') throw new ServerErrorHttpException('缺少公众号 AppSecret');
        return $secret;
    }

    private static function identity($value): ?string
    {
        return is_string($value) && preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $value) ? $value : null;
    }

    private static function get(string $path, array $query): array
    {
        $curl = curl_init('https://api.weixin.qq.com' . $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $data = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($data) || !empty($data['errcode'])) {
            Yii::warning('公众号接口失败 ' . $path . ' ' . (int) ($data['errcode'] ?? $status), __METHOD__);
            throw new ServerErrorHttpException('微信服务暂不可用，请重试');
        }
        return $data;
    }
}
