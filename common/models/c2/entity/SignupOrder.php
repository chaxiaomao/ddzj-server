<?php

namespace common\models\c2\entity;

use common\models\c2\query\LockingActiveQuery;
use DateTimeImmutable;
use DateTimeZone;
use yii\db\ActiveRecord;
use yii\db\Query;
use yii\web\ConflictHttpException;

/** Codex：报名订单，支付日志字段仅用于服务端。 */
class SignupOrder extends ActiveRecord
{
    const PENDING = 'pending';
    const PAID = 'paid';
    const CLOSED = 'closed';

    public static function tableName()
    {
        return '{{%signup_order}}';
    }

    public static function find()
    {
        return new LockingActiveQuery(static::class);
    }

    /** Codex：报名时间由数据库以 UTC 保存，按北京时间确定同桌报名日。 */
    public function signupCreatedAt(): DateTimeImmutable
    {
        return (new DateTimeImmutable($this->created_at, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('Asia/Shanghai'));
    }

    /** Codex：沿用运营排桌对支付、资料、桌型资格和签到状态的校验。 */
    public function canAssignTable(?FeUser $user): bool
    {
        return $this->payment_status === self::PAID && $user && $user->hasSignupProfile()
            && ($this->table_type !== 'female' || $user->gender === 'female') && !$this->checked_in_at;
    }

    /** Codex：地点随分桌写入报名订单，在活动锁下发放场次内唯一的签到码。 */
    public function assignTable(string $table, string $time, ?BlindBoxPartyGroup $group = null): int
    {
        return $this->updateAttributes([
            'table_no' => $table,
            'table_assigned_at' => $time,
            'late_minutes' => null,
            'checkin_code' => null,
            'session_checkin_code' => $this->nextCheckinCode(),
            'updated_at' => $time,
        ] + self::venueAttributes($group));
    }

    public static function venueAttributes(?BlindBoxPartyGroup $group): array
    {
        return [
            'venue_address' => $group->venue_address ?? null,
            'venue_longitude' => $group->venue_longitude ?? null,
            'venue_latitude' => $group->venue_latitude ?? null,
        ];
    }

    public function meetingLocation(?BlindBoxPartyGroup $group = null): ?array
    {
        $location = $group ?? $this;
        if ($location->venue_address === null || $location->venue_address === ''
            || $location->venue_longitude === null || $location->venue_latitude === null) {
            return null;
        }
        return [
            'name' => $location->venue_address,
            'longitude' => (float) $location->venue_longitude,
            'latitude' => (float) $location->venue_latitude,
        ];
    }

    public function issuedCheckinCode(): ?string
    {
        return $this->session_checkin_code ?? $this->checkin_code;
    }

    /** Codex：成员变动后作废原码，避免已转发的旧凭证签到到同场次其他成员。 */
    public function retireCheckinCode(string $time): void
    {
        $code = $this->issuedCheckinCode();
        if ($code !== null && preg_match('/^[0-9]{4}$/D', $code)) {
            static::getDb()->createCommand()->upsert('{{%signup_retired_code}}', $this->checkinScope() + [
                'code' => $code, 'created_at' => $time, 'updated_at' => $time,
            ], false)->execute();
        }
    }

    /** Codex：已签到的成员保留核销记录，其他成员获得新的签到码。 */
    public function renewCheckinCode(string $time): void
    {
        if ($this->checked_in_at) {
            return;
        }
        $this->retireCheckinCode($time);
        if ($this->updateAttributes([
            'checkin_code' => null, 'session_checkin_code' => $this->nextCheckinCode(), 'updated_at' => $time,
        ]) !== 1) {
            throw new ConflictHttpException('签到码更新失败，请刷新桌位后重试。');
        }
    }

    /** Codex：使用与唯一索引一致的场次范围，含无开场时间的补位场次。 */
    private function checkinScope(): array
    {
        return [
            'party_id' => $this->party_id,
            'event_date' => $this->event_date,
            'checkin_session' => $this->starts_at ?? '1000-01-01 00:00:00',
        ];
    }

    private function nextCheckinCode(): string
    {
        $scope = $this->checkinScope();
        $session = static::find()->where($scope);
        $issued = (clone $session)->select('session_checkin_code')->andWhere(['not', ['session_checkin_code' => null]])->column();
        $legacy = $session->select('checkin_code')->andWhere("checkin_code REGEXP '^[0-9]{4}$'")->column();
        $retired = (new Query())->select('code')->from('{{%signup_retired_code}}')->where($scope)->column(static::getDb());
        $used = array_fill_keys(array_merge($issued, $legacy, $retired), true);
        $start = random_int(0, 9999);
        for ($offset = 0; $offset < 10000; $offset++) {
            $code = sprintf('%04d', ($start + $offset) % 10000);
            if (!isset($used[$code])) {
                return $code;
            }
        }
        throw new ConflictHttpException('该场次的四位签到码已用完。');
    }

    public function fields()
    {
        return ['id', 'title', 'payment_status'];
    }
}
