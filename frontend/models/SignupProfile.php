<?php

namespace frontend\models;

use common\models\c2\entity\C2Log;
use frontend\models\c2\entity\BlindBoxPartyCity;
use frontend\models\c2\entity\FeUser;
use frontend\models\c2\entity\SignupOrder;
use Yii;
use yii\helpers\HtmlPurifier;
use yii\helpers\Json;
use yii\web\BadRequestHttpException;
use yii\web\ConflictHttpException;
use yii\web\NotFoundHttpException;
use yii\web\ServerErrorHttpException;

/** Codex：报名资料、微信手机号验证和协议版本。 */
class SignupProfile
{
    /** Codex：汇总账号资料；同一活动的同一天只计一次签到。 */
    public static function account(FeUser $user): array
    {
        $orders = SignupOrder::find()->where(['user_id' => $user->id, 'payment_status' => SignupOrder::PAID]);
        $attendedCount = (clone $orders)->select(['party_id', 'event_date'])->distinct()
            ->andWhere(['not', ['checked_in_at' => null]])->count();
        $pendingProfileOrderId = self::isComplete($user) ? null : (clone $orders)->select('id')
            ->orderBy(['paid_at' => SORT_DESC, 'id' => SORT_DESC])->scalar();
        $city = $user->city_code ? BlindBoxPartyCity::find()->select('name')->where(['code' => $user->city_code])->scalar() : null;
        $mobile = $user->mobile_number;
        return [
            'displayName' => $user->display_name,
            'avatar' => $user->avatar,
            'cityName' => $city ?: null,
            'gender' => $user->gender,
            'birthYear' => $user->birthday ? substr($user->birthday, 0, 4) : null,
            'maskedMobile' => $mobile ? '尾号 ' . substr($mobile, -4) : null,
            'attendedCount' => (int) $attendedCount,
            'pendingProfileOrderId' => $pendingProfileOrderId ?: null,
        ];
    }

    public static function manifest(FeUser $user, SignupOrder $order): array
    {
        $cities = BlindBoxPartyCity::openCatalog();
        return ['displayName' => $user->display_name, 'avatar' => $user->wx_avatar ?: $user->avatar, 'mobile' => $user->mobile_number,
            'contactMobile' => $order->contact_mobile ?? '',
            'gender' => $user->gender ?? '', 'birthday' => $user->birthday ?? '', 'cityCode' => $user->city_code ?? $order->city_code,
            'cities' => $cities];
    }

    public static function policy(string $key): array
    {
        if (!in_array($key, ['terms', 'privacy'], true)) {
            throw new NotFoundHttpException('未找到该协议');
        }
        $policy = Yii::$app->params['signup_policies'][$key] ?? [];
        if (empty($policy['title']) || empty($policy['version'])) {
            throw new ServerErrorHttpException('协议配置缺少标题或版本');
        }
        // 协议正文允许留空，报名仍记录配置中的协议版本。
        $html = $policy['html'] ?? '';
        return [
            'title' => $policy['title'],
            'version' => $policy['version'],
            'html' => $html === '' ? '' : HtmlPurifier::process($html),
        ];
    }

    /** Codex：协议记录与资料在同一事务保存，作为账号已完善资料的标记。 */
    public static function isComplete(FeUser $user): bool
    {
        return $user->hasSignupProfile();
    }

    /** Codex：排桌与同桌列表使用相同的账号资料条件。 */
    public static function completedUsersCondition(): array
    {
        return ['<>', 'users.policy_consent', ''];
    }

    /** Codex：沿用已填写的联系号码，兼容仅授权微信手机号的账号。 */
    public static function reusableContact(FeUser $user): ?string
    {
        $contact = SignupOrder::find()->select('contact_mobile')
            ->where(['user_id' => $user->id, 'payment_status' => SignupOrder::PAID])
            ->andWhere(['<>', 'contact_mobile', ''])
            ->orderBy(['paid_at' => SORT_DESC, 'id' => SORT_DESC])->scalar();

        return ($contact ?: $user->mobile_number) ?: null;
    }

    public static function complete(FeUser $user, SignupOrder $order, array $data): void
    {
        if (self::isComplete($user)) {
            return;
        }
        $name = is_string($data['displayName'] ?? null) ? trim($data['displayName']) : '';
        $birthday = $data['birthday'] ?? '';
        $gender = $data['gender'] ?? '';
        $city = $data['cityCode'] ?? '';
        $manualPhone = $data['contactMobile'] ?? '';
        if (!is_string($manualPhone) || ($manualPhone !== '' && !preg_match('/^1[3-9][0-9]{9}$/D', $manualPhone))) {
            throw new BadRequestHttpException('请输入有效的联系手机号');
        }
        $contact = $manualPhone ?: $user->mobile_number;
        if ($name === '' || mb_strlen($name) > 24 || !is_string($birthday) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $birthday)
            || !checkdate((int) substr($birthday, 5, 2), (int) substr($birthday, 8, 2), (int) substr($birthday, 0, 4))
            || $birthday < '1900-01-01' || $birthday > SignupOrder::beijingTime()->format('Y-m-d')
            || !in_array($gender, ['female', 'male', 'unknown'], true) || !is_string($city)
            || !BlindBoxPartyCity::find()->where(['code' => $city, 'status' => 1])->exists()
            || ($data['agree'] ?? false) !== true || !$contact) {
            throw new BadRequestHttpException('请填写完整资料、提供联系手机号并同意协议');
        }
        if ($order->table_type === 'female' && $gender !== 'female') {
            throw new ConflictHttpException('此订单选择了全女桌，请确认填写的资料');
        }
        $now = SignupOrder::beijingTime()->format('Y-m-d H:i:s');
        $agreement = ['terms' => self::policy('terms')['version'], 'privacy' => self::policy('privacy')['version'], 'acceptedAt' => $now];
        SignupOrder::getDb()->transaction(static function () use ($user, $order, $name, $birthday, $gender, $city, $agreement, $now, $contact) {
            $lockedUser = FeUser::find()->where(['id' => $user->id])->oneForUpdate();
            if (self::isComplete($lockedUser)) {
                return;
            }
            $lockedUser->updateAttributes(['display_name' => $name, 'birthday' => $birthday, 'gender' => $gender, 'city_code' => $city,
                'policy_consent' => Json::encode($agreement), 'updated_at' => $now]);
            $order->updateAttributes(['profile_at' => $now, 'contact_mobile' => $contact, 'updated_at' => $now]);
        });
    }

    public static function bindPhone(FeUser $user, $code): string
    {
        if (!is_string($code) || $code === '' || strlen($code) > 256) {
            throw new BadRequestHttpException('缺少手机号授权凭证');
        }
        $appId = Yii::$app->params['wx_appid'] ?? '';
        $cacheKey = ['signup-phone-token', $appId];
        $token = Yii::$app->cache->get($cacheKey);
        if (!$token) {
            $query = http_build_query(['grant_type' => 'client_credential', 'appid' => $appId, 'secret' => Yii::$app->params['wx_app_secret'] ?? '']);
            $response = self::wechat('/cgi-bin/token?' . $query);
            $token = $response['access_token'] ?? '';
            if ($token === '') {
                self::phoneError($response);
            }
            Yii::$app->cache->set($cacheKey, $token, max(1, (int) ($response['expires_in'] ?? 0) - 180));
        }
        $response = self::wechat('/wxa/business/getuserphonenumber?access_token=' . rawurlencode($token), ['code' => $code]);
        $phone = $response['phone_info']['phoneNumber'] ?? '';
        if (!is_string($phone) || !preg_match('/^\+?[0-9]{6,20}$/D', $phone)) {
            if (in_array((int) ($response['errcode'] ?? 0), [40001, 42001], true)) {
                Yii::$app->cache->delete($cacheKey);
            }
            self::phoneError($response);
        }
        $user->updateAttributes(['mobile_number' => $phone, 'updated_at' => SignupOrder::beijingTime()->format('Y-m-d H:i:s')]);
        return $phone;
    }

    private static function wechat(string $path, ?array $data = null): array
    {
        $curl = curl_init('https://api.weixin.qq.com' . $path);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6]);
        if ($data !== null) {
            curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => Json::encode($data),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
        }
        try {
            $body = curl_exec($curl);
            $http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        } finally {
            curl_close($curl);
        }
        return $http === 200 && is_string($body) ? (json_decode($body, true) ?: []) : [];
    }

    private static function phoneError(array $response): void
    {
        C2Log::recordError('signup.phone', '微信手机号获取失败，错误码 ' . (int) ($response['errcode'] ?? 0));
        throw new ServerErrorHttpException('获取微信绑定手机号失败，请重新授权');
    }

    /** Codex：验证头像格式后只写入用户的 wx_avatar，保留旧头像字段。 */
    public static function saveAvatar(FeUser $user, $encoded): void
    {
        $bytes = is_string($encoded) && strlen($encoded) <= 2800000 ? base64_decode($encoded, true) : false;
        $info = $bytes ? @getimagesizefromstring($bytes) : false;
        $types = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];
        if (!$info || strlen($bytes) > 2 * 1024 * 1024 || !isset($types[$info[2]]) || $info[0] > 4000 || $info[1] > 4000) {
            throw new BadRequestHttpException('请使用小于2 MB的 JPG、PNG 或 WebP 头像');
        }
        $user->updateAttributes([
            'wx_avatar' => 'data:' . $types[$info[2]] . ';base64,' . base64_encode($bytes),
            'updated_at' => SignupOrder::beijingTime()->format('Y-m-d H:i:s'),
        ]);
    }
}
