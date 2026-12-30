<?php

namespace frontend\models\c2\entity;

use common\components\Wechat\SignupPayment;
use common\helpers\CodeGenerator;
use common\models\c2\entity\C2Log;
use common\models\c2\entity\BlindBoxPartyGroup;
use DateTimeImmutable;
use DateTimeZone;
use frontend\models\SignupProfile;
use Yii;
use yii\helpers\Json;
use yii\web\BadRequestHttpException;
use yii\web\ConflictHttpException;
use yii\web\NotFoundHttpException;
use yii\web\ServerErrorHttpException;

/** Codex：报名金额、座位占用、支付确认及揭晓时间均由服务端计算。 */
class SignupOrder extends \common\models\c2\entity\SignupOrder
{
    public static function beijingTime($time = 'now'): DateTimeImmutable
    {
        return new DateTimeImmutable($time, new DateTimeZone('Asia/Shanghai'));
    }

    /** Codex：从数据库读取场次和券面金额。创建时必须重新验证。 */
    public static function quote(FeUser $user, array $input): array
    {
        $id = $input['blindBoxPartyId'] ?? '';
        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,18}$/D', $id)
            || !is_string($input['dateId'] ?? null) || !is_string($input['tableTypeId'] ?? null)
            || !is_int($input['quantity'] ?? null)) {
            throw new BadRequestHttpException('报名选项无效');
        }
        $party = BlindBoxParty::find()->published()->andWhere(['id' => $id])->one();
        if (!$party) {
            throw new NotFoundHttpException('该活动已下架');
        }
        $detail = $party->detail();
        $date = array_column($detail['dates'], null, 'id')[$input['dateId']] ?? null;
        $table = array_column($detail['tableTypes'], null, 'id')[$input['tableTypeId']] ?? null;
        $quantity = $input['quantity'];
        if (!$date || !$date['bookable'] || !$table || !in_array($quantity, $detail['partySizes'], true)) {
            throw new ConflictHttpException('该场次或桌型当前无法预约');
        }
        $now = self::beijingTime()->format('Y-m-d H:i:s');
        $occupied = static::find()->where(['party_id' => $party->id, 'event_date' => $date['date']])
            ->andWhere(['or', ['payment_status' => self::PAID],
                ['and', ['payment_status' => self::PENDING], ['or', ['not', ['payment_request' => null]], ['>', 'expires_at', $now]]]])
            ->sum('quantity');
        if ($quantity + (int) $occupied + $date['enrolledCount'] > $date['capacity']) {
            throw new ConflictHttpException('该场次余位不足');
        }

        $fee = $date['feeFen'] * $quantity;
        $hasOrder = static::find()->where(['user_id' => $user->id])->andWhere([
            'or', ['payment_status' => self::PAID],
            ['and', ['coupon_id' => 'first-order', 'payment_status' => self::PENDING],
                ['or', ['not', ['payment_request' => null]], ['>', 'expires_at', $now]]],
        ])->exists();
        $coupon = null;
        if (!$hasOrder && $fee > 0) {
            $coupon = ['id' => 'first-order', 'title' => '首单优惠', 'subtitle' => '新人首次下单享受20元优惠券',
                'rules' => '每人限用一次，单笔订单最多抵扣20元。', 'discountFen' => min(2000, $fee)];
        }
        return ['title' => $detail['title'], 'coverUrl' => $detail['coverUrl'], 'cityName' => $party->city_name,
            'cityCode' => $party->city_code, 'date' => $date['date'], 'startsAt' => $date['startsAt'],
            'quantity' => $quantity, 'tableTitle' => $table['title'], 'feeFen' => $fee,
            'freeCancellationHours' => $detail['freeCancellationHours'], 'coupon' => $coupon];
    }

    public static function createFor(FeUser $user, array $input): self
    {
        $requestId = $input['requestId'] ?? '';
        $partyId = $input['blindBoxPartyId'] ?? '';
        $coupon = $input['couponId'] ?? null;
        if (!is_string($requestId) || !preg_match('/^[a-z0-9-]{8,64}$/D', $requestId)
            || !is_string($partyId) || !ctype_digit($partyId)
            || ($coupon !== null && $coupon !== 'first-order')) {
            throw new BadRequestHttpException('报名请求无效');
        }
        return static::getDb()->transaction(static function () use ($user, $input, $partyId, $requestId, $coupon) {
            // 同一用户的首单券和同一活动的余位检查都需要串行执行。
            $lockedUser = FeUser::find()->where(['id' => $user->id])->oneForUpdate();
            BlindBoxParty::find()->select('id')->where(['id' => $partyId])->oneForUpdate();
            $existing = static::findOne(['user_id' => $user->id, 'request_id' => $requestId]);
            if ($existing) {
                if ((string) $existing->party_id !== $partyId || (int) $existing->quantity !== ($input['quantity'] ?? null)
                    || $existing->table_type !== ($input['tableTypeId'] ?? null) || $existing->coupon_id !== $coupon
                    || (int) $existing->total_fen !== ($input['expectedTotalFen'] ?? null)
                    || $existing->date_option !== ($input['dateId'] ?? null)) {
                    throw new ConflictHttpException('订单请求编号已被使用');
                }
                return $existing;
            }
            if (($input['tableTypeId'] ?? null) === 'female' && SignupProfile::isComplete($lockedUser) && $lockedUser->gender !== 'female') {
                throw new ConflictHttpException('此活动的全女桌仅限女性预约，请重新选择桌型');
            }
            $quote = self::quote($user, $input);
            if ($coupon !== null && $quote['coupon'] === null) {
                throw new ConflictHttpException('首单优惠券不可用，请返回重选');
            }
            $now = self::beijingTime();
            $expires = $now->modify('+15 minutes');
            if ($quote['startsAt']) {
                $expires = min($expires, self::beijingTime($quote['startsAt']));
            } else {
                $expires = min($expires, $now->modify('tomorrow'));
            }
            if ($expires->getTimestamp() - $now->getTimestamp() < 60) {
                throw new ConflictHttpException('距离活动开始太近，报名已关闭');
            }
            $discount = $coupon ? $quote['coupon']['discountFen'] : 0;
            $total = $quote['feeFen'] - $discount;
            if (($input['expectedTotalFen'] ?? null) !== $total) {
                throw new ConflictHttpException('订单金额已变化，请重新确认');
            }
            $order = new static();
            $order->setAttributes([
                // 'id' => 'DD56' . strtoupper(bin2hex(random_bytes(12))),
                'id' => sprintf('%1$s%2$s%3$s%4$08d', 'DD', date("His"), rand(9, 99), rand(99, 999)),
                'user_id' => $user->id,
                'party_id' => $partyId,
                'request_id' => $requestId, 'title' => $quote['title'], 'city_code' => $quote['cityCode'],
                'event_date' => $quote['date'], 'date_option' => $input['dateId'], 'starts_at' => $quote['startsAt'] ? self::beijingTime($quote['startsAt'])->format('Y-m-d H:i:s') : null,
                'table_type' => $input['tableTypeId'], 'quantity' => $quote['quantity'],
                'price_fen' => $quote['feeFen'], 'discount_fen' => $discount, 'coupon_id' => $coupon,
                'total_fen' => $total, 'payment_status' => self::PENDING,
                'created_at' => gmdate('Y-m-d H:i:s'),
                'expires_at' => $expires->format('Y-m-d H:i:s'),
            ], false);
            if (!$order->insert(false)) {
                throw new ServerErrorHttpException('报名订单创建失败');
            }
            return $order;
        });
    }

    /** Codex：锁定订单后记录请求，再向微信发起预支付。网络超时仍保留占位供后续核对。 */
    public function preparePayment(FeUser $user, string $channel = 'mini-program'): array
    {
        $mutex = new \yii\mutex\MysqlMutex(['db' => static::getDb()]);
        $key = 'signup-prepay:' . $this->id;
        if (!$mutex->acquire($key, 3)) {
            throw new ConflictHttpException('订单正在发起支付，请稍后重试');
        }
        try {
            if (!$this->refresh()) throw new NotFoundHttpException('未找到该报名订单');
            return $this->preparePaymentForChannel($user, $channel);
        } finally {
            $mutex->release($key);
        }
    }

    private function preparePaymentForChannel(FeUser $user, string $channel): array
    {
        if ($this->payment_status === self::PAID) {
            return ['order' => $this->presentation(), 'payment' => null];
        }
        $now = self::beijingTime();
        if ($this->payment_status !== self::PENDING || self::beijingTime($this->expires_at) <= $now) {
            throw new ConflictHttpException('订单支付时间已结束，请重新报名');
        }
        if ((int) $this->total_fen === 0) {
            $time = $now->format('Y-m-d H:i:s');
            $this->markPaid($time, ['payment_result' => Json::encode(['channel' => 'zero_total'])], true);
            if ($this->payment_status !== self::PAID) {
                throw new ConflictHttpException('订单支付时间已结束，请重新报名');
            }
            return ['order' => $this->presentation(), 'payment' => null];
        }
        if ($channel === 'browser') {
            throw new ConflictHttpException('请在微信内打开订单后支付');
        }
        $official = $channel === 'official-account';
        $openid = $official ? $user->gzh_openid : $user->wx_openid;
        if (!$openid) {
            throw new ConflictHttpException($official ? '请先完成公众号网页授权' : '请使用微信小程序登录后支付');
        }
        $gateway = new SignupPayment($official);
        $previous = $this->payment_request ? json_decode($this->payment_request, true) : null;
        if ($this->payment_request && ($previous['api_version'] ?? null) !== 2) {
            throw new ConflictHttpException('该订单已发起旧版支付，请先在订单记录核对状态');
        }
        if ($previous && (($previous['channel'] ?? 'mini-program') !== $channel || ($previous['appid'] ?? '') !== $gateway->appId)) {
            throw new ConflictHttpException('该订单已通过其他渠道发起支付，请返回原渠道完成或等待订单关闭');
        }
        if (!$this->prepay_id) {
            $ip = Yii::$app->request->userIP;
            if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                throw new ServerErrorHttpException('无法获取支付终端 IP，请稍后重试');
            }
            $expires = self::beijingTime($this->expires_at);
            if ($expires->getTimestamp() - $now->getTimestamp() <= 60) {
                throw new ConflictHttpException('订单即将超时，请在订单记录中核对支付状态');
            }
            $payload = [
                'body' => mb_strcut($this->title, 0, 128, 'UTF-8'),
                'out_trade_no' => $this->id,
                'time_start' => $now->format('YmdHis'),
                'time_expire' => $expires->format('YmdHis'),
                'notify_url' => $gateway->notifyUrl(),
                'spbill_create_ip' => $ip,
                'total_fee' => (int) $this->total_fen,
                'fee_type' => 'CNY',
                'trade_type' => 'JSAPI',
                'openid' => $openid,
            ];
            $summary = $payload + ['api_version' => 2, 'appid' => $gateway->appId, 'mch_id' => $gateway->merchant, 'channel' => $channel,
                'attempt' => bin2hex(random_bytes(8))];
            unset($summary['openid'], $summary['spbill_create_ip']);
            $registered = static::updateAll(['payment_request' => Json::encode($summary)],
                ['and', ['id' => $this->id, 'payment_status' => self::PENDING], ['>', 'expires_at', $now->format('Y-m-d H:i:s')]]);
            if (!$registered) {
                throw new ConflictHttpException('订单支付状态已变化，请刷新后重试');
            }
            try {
                [$response, $verified] = $gateway->unifiedOrder($payload);
            } catch (\Throwable $error) {
                $this->updateAttributes(['payment_response' => Json::encode(['api_version' => 2, 'event' => 'response_unavailable'])]);
                C2Log::recordError('signup.payment', '微信 V2 统一下单响应不可用');
                throw $error;
            }

            $prepay = $response['prepay_id'] ?? '';
            $success = $verified && ($response['return_code'] ?? '') === 'SUCCESS'
                && ($response['result_code'] ?? '') === 'SUCCESS' && ($response['trade_type'] ?? '') === 'JSAPI'
                && preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $prepay);
            $updates = ['payment_response' => Json::encode(['api_version' => 2, 'verified' => $verified]
                + array_intersect_key($response, array_flip(['return_code', 'result_code', 'err_code', 'trade_type', 'prepay_id'])))];
            if ($success) {
                $updates['prepay_id'] = $prepay;
            }
            $this->updateAttributes($updates);
            if (!$success) {
                C2Log::recordError('signup.payment', '微信 V2 统一下单失败');
                throw new ServerErrorHttpException('微信预支付失败，请在订单记录中重试');
            }
        }
        return ['order' => $this->presentation(), 'payment' => $gateway->paymentConfig($this->prepay_id)];
    }

    /** Codex：只用签名验证通过的微信结果更新订单；临期订单先向微信核对。 */
    public function refreshPayment(): void
    {
        if ($this->payment_status !== self::PENDING) {
            return;
        }
        $expired = self::beijingTime($this->expires_at) <= self::beijingTime();
        if (!$this->payment_request) {
            if ($expired) {
                $this->closePending();
            }
            return;
        }

        $gateway = new SignupPayment($this->usesOfficialPayment());
        [$result, $verified] = $gateway->queryOrder($this->id);
        if (!$verified || ($result['return_code'] ?? '') !== 'SUCCESS') {
            throw new ServerErrorHttpException('微信支付查询暂不可用，请稍后重试');
        }
        if (($result['result_code'] ?? '') === 'SUCCESS') {
            if (($result['out_trade_no'] ?? '') !== $this->id) {
                throw new BadRequestHttpException('微信查询结果与订单不符');
            }
            $state = $result['trade_state'] ?? '';
            if ($state === 'SUCCESS') {
                $this->confirmWechat($gateway, $result);
                return;
            }
            if (in_array($state, ['CLOSED', 'REVOKED', 'PAYERROR'], true)) {
                $this->closePending();
                return;
            }
            if ($expired && $state === 'NOTPAY') {
                [$closed, $closeVerified] = $gateway->closeOrder($this->id);
                if ($closeVerified && ($closed['return_code'] ?? '') === 'SUCCESS'
                    && ($closed['result_code'] ?? '') === 'SUCCESS') {
                    $this->closePending();
                }
            }
        } elseif ($expired && ($result['err_code'] ?? '') === 'ORDERNOTEXIST'
            && self::beijingTime($this->expires_at)->modify('+2 minutes') < self::beijingTime()) {
            $this->closePending();
        }
        $this->refresh();
    }

    private function closePending(): void
    {
        static::updateAll(['payment_status' => self::CLOSED, 'updated_at' => self::beijingTime()->format('Y-m-d H:i:s')],
            ['id' => $this->id, 'payment_status' => self::PENDING]);
        $this->refresh();
    }

    private function usesOfficialPayment(): bool
    {
        $request = json_decode($this->payment_request ?: '', true);
        return ($request['channel'] ?? '') === 'official-account';
    }

    public function confirmWechat(SignupPayment $gateway, array $result): void
    {
        $user = FeUser::findOne($this->user_id);
        $official = $this->usesOfficialPayment();
        $expectedAppId = (string) (Yii::$app->params[$official ? 'gzh_appid' : 'wx_appid'] ?? '');
        $openid = $official ? ($user->gzh_openid ?? null) : ($user->wx_openid ?? null);
        $total = $result['total_fee'] ?? '';
        $transactionId = $result['transaction_id'] ?? '';
        if (($result['out_trade_no'] ?? '') !== $this->id || ($result['trade_state'] ?? '') !== 'SUCCESS'
            || ($result['appid'] ?? '') !== $gateway->appId || ($result['mch_id'] ?? '') !== $gateway->merchant
            || !ctype_digit($total) || strlen($total) > 10 || (int) $total !== (int) $this->total_fen
            || ($result['fee_type'] ?? 'CNY') !== 'CNY'
            || $gateway->appId !== $expectedAppId || !$openid || ($result['openid'] ?? '') !== $openid
            || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $transactionId)) {
            throw new BadRequestHttpException('微信支付结果与订单不符');
        }
        $now = self::beijingTime()->format('Y-m-d H:i:s');
        $summary = ['api_version' => 2] + array_intersect_key($result, array_flip([
            'out_trade_no', 'transaction_id', 'trade_state', 'time_end', 'total_fee', 'fee_type', 'cash_fee',
        ]));
        $this->markPaid($now, ['transaction_id' => $transactionId, 'payment_result' => Json::encode($summary)]);
        if ($this->payment_status !== self::PAID || $this->transaction_id !== $transactionId) {
            throw new ConflictHttpException('微信交易与已记录状态冲突');
        }
    }

    /** Codex：在同一事务中确认支付并复用已完成的报名资料。 */
    private function markPaid(string $time, array $payment, bool $requireUnexpired = false): void
    {
        static::getDb()->transaction(function () use ($time, $payment, $requireUnexpired) {
            $user = FeUser::find()->where(['id' => $this->user_id])->oneForUpdate();
            $attributes = ['payment_status' => self::PAID, 'paid_at' => $time, 'updated_at' => $time] + $payment;
            if ($user && SignupProfile::isComplete($user)) {
                $attributes['contact_mobile'] = SignupProfile::reusableContact($user);
            }

            $condition = ['id' => $this->id, 'payment_status' => self::PENDING];
            if ($requireUnexpired) {
                $condition = ['and', $condition, ['>', 'expires_at', $time]];
            }
            static::updateAll($attributes, $condition);
            $this->refresh();
        });
    }

    public function eventStart(): DateTimeImmutable
    {
        return self::beijingTime($this->starts_at ?: $this->event_date);
    }

    private function isAssigned(): bool
    {
        return (int) $this->status === 1 && $this->payment_status === self::PAID
            && $this->table_no !== null && $this->table_no !== '';
    }

    public function acceptsLateNotice(DateTimeImmutable $now, int $matchHours): bool
    {
        return $this->isAssigned() && !$this->checked_in_at && $now->format('Y-m-d') === $this->event_date
            && $now >= $this->eventStart()->modify('-' . $matchHours . ' hours');
    }

    /** Codex：同桌资料和晚到通知使用同一场次、桌号与报名资格范围。 */
    public function peerOrders(): \yii\db\ActiveQuery
    {
        return static::find()->alias('orders')->innerJoin(['users' => FeUser::tableName()], 'users.id = orders.user_id')
            ->where([
                'orders.party_id' => $this->party_id, 'orders.event_date' => $this->event_date,
                'orders.starts_at' => $this->starts_at, 'orders.table_type' => $this->table_type,
                'orders.table_no' => $this->table_no, 'orders.payment_status' => self::PAID,
                'orders.status' => 1, 'users.status' => 1,
            ])->andWhere(['<>', 'orders.user_id', $this->user_id])->andWhere(SignupProfile::completedUsersCondition());
    }

    public function presentation(bool $includeProgress = false, ?FeUser $user = null): array
    {
        $user = $user ?? FeUser::findOne($this->user_id);
        $profileReady = $user && SignupProfile::isComplete($user);
        $party = BlindBoxParty::findOne($this->party_id);
        $matchHours = $party ? (int) $party->match_reveal_hours : 48;
        $venueHours = $party && $party->venue_unlock_hours !== null ? (int) $party->venue_unlock_hours : null;
        $now = self::beijingTime();
        $start = $this->eventStart();
        $revealAt = $start->modify('-' . $matchHours . ' hours');
        $assigned = $profileReady && $this->isAssigned();
        $matched = $assigned && $now >= $revealAt;
        $group = $matched ? BlindBoxPartyGroup::find()->forParty($this->party_id)->andWhere([
            'event_date' => $this->event_date, 'starts_at' => $this->starts_at, 'table_no' => $this->table_no,
        ])->one() : null;
        $venueUnlockAt = $venueHours === null || !empty($group->venue_publish_now)
            ? null : max($revealAt, $start->modify('-' . $venueHours . ' hours'));
        $venueRevealed = $party && $matched && ($venueUnlockAt === null || $now >= $venueUnlockAt);
        $venue = $venueRevealed ? ($group ?? $this)->venue_address : null;
        $code = $matched && !$this->checked_in_at ? $this->issuedCheckinCode() : null;
        $peers = [];
        if ($matched) {
            $query = $this->peerOrders()
                ->select(['id' => 'users.id', 'name' => 'users.display_name', 'avatar' => 'users.avatar'])->distinct();
            if ($includeProgress) {
                $query->addSelect(['wxAvatar' => 'users.wx_avatar'])->orderBy(['users.id' => SORT_ASC]);
            }
            $peers = $query->asArray()->all();
            if ($includeProgress) {
                foreach ($peers as &$peer) {
                    $peer['avatar'] = $peer['wxAvatar'] ?: $peer['avatar'];
                    unset($peer['wxAvatar']);
                }
                unset($peer);
            }
        }
        $data = ['id' => $this->id, 'title' => $this->title, 'date' => $this->event_date,
            'startsAt' => $this->starts_at ? $start->format(DATE_ATOM) : null, 'paidFen' => (int) $this->total_fen,
            'quantity' => (int) $this->quantity, 'paymentStatus' => $this->payment_status, 'profileReady' => $profileReady,
            'stage' => $this->checked_in_at ? 'checked-in' : ($matched ? 'matched' : ($profileReady ? 'matching' : 'profile')),
            'matchHours' => $matchHours, 'venueHours' => $venueHours, 'venue' => $venue, 'table' => $matched ? $this->table_no : null,
            'freeCancellationHours' => $party ? (int) $party->free_cancellation_hours : null,
            'checkinCode' => $code, 'cityCode' => $this->city_code, 'peers' => $peers];
        if ($includeProgress) {
            $data['assigned'] = $assigned;
            $data['revealAt'] = $revealAt->format(DATE_ATOM);
            $data['venueUnlockAt'] = $venueUnlockAt ? $venueUnlockAt->format(DATE_ATOM) : null;
            $data['tableName'] = $group->table_name ?? null;
            $data['checkinOpensAt'] = self::beijingTime($this->event_date)->format(DATE_ATOM);
            $data['checkinDay'] = $now->format('Y-m-d') === $this->event_date;
            $data['canNotifyLate'] = $matched && (bool) $peers && $this->acceptsLateNotice($now, $matchHours);
            $data['lateMinutes'] = $matched && $this->late_minutes !== null ? (int) $this->late_minutes : null;
            $data['meetingLocation'] = $venueRevealed ? $this->meetingLocation($group) : null;
            $data['icebreaker'] = $matched ? $this->tableIcebreaker() : null;
        }
        return $data;
    }

    /** Codex：同一场次、同一桌的参与者看到同一道开场题。 */
    private function tableIcebreaker(): string
    {
        $questions = [
            '如果要给今天这桌起个名字，你会叫什么？',
            '如果能带大家去你最熟悉的一条街，你想在哪里停下？',
            '最近有什么小事让你觉得今天过得很值？',
            '如果可以送给同桌一件代表你家乡的小礼物，你会选什么？',
        ];
        $key = implode('|', [$this->party_id, $this->event_date, $this->starts_at, $this->table_type, $this->table_no]);
        return $questions[hexdec(substr(hash('crc32b', $key), 0, 2)) % count($questions)];
    }
}
