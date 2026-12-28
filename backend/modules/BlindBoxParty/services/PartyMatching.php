<?php

namespace backend\modules\BlindBoxParty\services;

use backend\models\c2\entity\BlindBoxParty;
use backend\models\c2\entity\BlindBoxPartyGroup;
use backend\models\c2\entity\SignupOrder;
use common\models\c2\entity\BlindBoxPartyCity;
use common\models\c2\statics\BlindBoxPartyTableType;
use cza\base\models\statics\EntityModelStatus;
use DateTimeImmutable;
use DateTimeZone;
use yii\helpers\Json;
use yii\web\ConflictHttpException;
use yii\web\NotFoundHttpException;
use yii\web\ServerErrorHttpException;

/** Codex：在活动锁下统一保存自动排桌和人工调整。 */
class PartyMatching
{
    public const POOL_PAGE_SIZE = 24;

    public static function preview(string $id): array
    {
        return BlindBoxParty::getDb()->transaction(static function () use ($id) {
            $party = self::party($id);
            return [
                'title' => $party->title,
                'completed_at' => $party->match_completed_at,
            ] + self::counts(self::orders($id));
        });
    }

    public static function execute(string $id): array
    {
        return BlindBoxParty::getDb()->transaction(static function () use ($id) {
            $party = self::party($id, true);
            if ($party->match_completed_at !== null) {
                return self::result($party);
            }

            if (BlindBoxPartyGroup::find()->forParty($id)->exists()) {
                throw new ConflictHttpException('该组局已启用桌位管理，请选择桌子后匹配。');
            }

            $capacity = (int) $party->seats_per_table;
            if ($capacity < 1) {
                throw new ConflictHttpException('请先设置有效的每桌人数。');
            }
            $orders = self::orders($id, true);
            $before = self::counts($orders);
            if ($before['successful'] === 0) {
                throw new ConflictHttpException('当前暂无成功报名的成员。');
            }
            $time = self::now();
            $used = self::importTables($party, $orders);
            $scheduled = self::scheduledUsers($orders);
            $buckets = [];
            $reasons = [];
            foreach ($orders as $order) {
                if (!self::active($order) || self::assigned($order)) {
                    continue;
                }
                $reason = self::reason($party, $order);
                if ($reason !== null) {
                    self::countReason($reasons, $reason, (int) $order->quantity);
                    continue;
                }
                $attendance = self::attendanceKey($order);
                if (isset($scheduled[$attendance])) {
                    self::countReason($reasons, '同一用户在该场次已有分组或有另一笔合格报名', (int) $order->quantity);
                    continue;
                }
                $scheduled[$attendance] = true;
                // 活动可包含多场。报名日按北京时间分隔，另外保留每一场及桌型的边界。
                $key = implode('|', [$order->event_date, $order->starts_at, $order->table_type, self::signupDate($order)]);
                $buckets[$key][] = $order;
            }

            $assigned = $groupCount = 0;
            foreach ($buckets as $candidates) {
                shuffle($candidates);
                $session = $candidates[0]->event_date;
                $next = 1;
                $remainingSeats = array_sum(array_map(static function ($order) { return (int) $order->quantity; }, $candidates));
                while ($remainingSeats >= $capacity && ($batch = self::fullTable($candidates, $capacity))) {
                    while (isset($used[$session][(string) $next])) {
                        $next++;
                    }
                    $number = (string) $next++;
                    $used[$session][$number] = true;
                    $first = $candidates[$batch[0]];
                    $group = self::createGroup($id, $session, $number, $first->starts_at, $first->table_type, self::signupDate($first));
                    foreach ($batch as $index) {
                        self::assign($candidates[$index], $group, $time);
                        unset($candidates[$index]);
                    }
                    $groupCount++;
                    $assigned += $capacity;
                    $remainingSeats -= $capacity;
                }
                if ($remainingSeats > 0) {
                    self::countReason($reasons, '同一场次、报名日和桌型的订单无法凑满一桌', $remainingSeats);
                }
            }

            $result = [
                'completed_at' => $time,
                'groups_created' => $groupCount,
                'assigned' => $assigned,
                'remaining' => $before['pending'] - $assigned,
                'reasons' => $reasons,
            ];
            if ($party->updateAttributes(['match_completed_at' => $time, 'match_result' => Json::encode($result)]) !== 1) {
                throw new ServerErrorHttpException('无法保存匹配结果，本次匹配已回滚。');
            }
            return $result;
        });
    }

    public static function details(string $id, ?string $groupId, int $page, ?string $sessionKey = null): array
    {
        return BlindBoxParty::getDb()->transaction(static function () use ($id, $groupId, $page, $sessionKey) {
            $party = self::party($id);
            $result = $party->match_completed_at === null ? null : self::result($party);
            $orders = self::orders($id);
            $byTable = [];
            foreach ($orders as $order) {
                if (self::active($order) && self::assigned($order)) {
                    $byTable[self::sessionKey($order->event_date, $order->starts_at)][self::numberKey($order->table_no)][] = $order;
                }
            }
            $groups = BlindBoxPartyGroup::find()->forParty($id)->orderBy(['event_date' => SORT_ASC, 'id' => SORT_ASC])->all();
            $sessions = self::sessionSummaries($party, $orders, $groups);
            $sessionKey = $sessionKey ?? ($sessions[0]['key'] ?? null);
            $selected = $groupId === null ? null : self::findGroup($id, $groupId);
            if ($selected === null) {
                foreach ($groups as $group) {
                    if (self::sessionKey($group->event_date, $group->starts_at) === $sessionKey) {
                        $selected = $group;
                        break;
                    }
                }
            }
            $tables = [];
            $selectedTable = null;
            $capacity = self::tableCapacity($party);
            foreach ($groups as $group) {
                $members = $byTable[self::sessionKey($group->event_date, $group->starts_at)][self::numberKey($group->table_no)] ?? [];
                $signupDate = self::tableSignupDate($group, $members);
                $table = [
                    'id' => (string) $group->id,
                    'number' => $group->table_no,
                    'table_name' => $group->table_name,
                    'remark' => $group->remark,
                    'venue_publish_now' => (bool) $group->venue_publish_now,
                    'event_date' => $group->event_date,
                    'starts_at' => $group->starts_at,
                    'signup_date' => $signupDate,
                    'table_type' => $group->table_type,
                    'table_type_label' => $group->table_type ? BlindBoxPartyTableType::getData($group->table_type, 'label') : null,
                    'count' => self::seats($members),
                    'capacity' => $capacity,
                    'issue' => self::groupIssue($party, $group, $signupDate),
                ] + SignupOrder::venueAttributes($group);
                $tables[] = $table;
                if ($table['id'] === (string) ($selected->id ?? '')) {
                    $selectedTable = $table;
                }
            }
            $members = $selected ? ($byTable[self::sessionKey($selected->event_date, $selected->starts_at)][self::numberKey($selected->table_no)] ?? []) : [];
            $remaining = max(0, $capacity - self::seats($members));
            $pool = $selectedTable && $remaining && !$selectedTable['issue']
                ? self::candidates($party, $orders, $remaining, $selected, $selectedTable['signup_date'])
                : [];
            $total = count($pool);
            $page = min($page, max(1, (int) ceil($total / self::POOL_PAGE_SIZE)));
            $pool = array_slice($pool, ($page - 1) * self::POOL_PAGE_SIZE, self::POOL_PAGE_SIZE);
            $cities = BlindBoxPartyCity::find()->select('name')->indexBy('code')->column();
            $present = static function ($order) use ($cities) { return self::member($order, $cities); };
            return [
                'title' => $party->title,
                'cover_url' => $party->cover_url,
                'result' => $result,
                'counts' => self::counts($orders),
                'sessions' => $sessions,
                'groups' => $tables,
                'selected_id' => $selected ? (string) $selected->id : null,
                'members' => array_map($present, $members),
                'pool' => array_map($present, $pool),
                'pool_total' => $total,
                'pool_page' => $page,
                'pool_page_size' => self::POOL_PAGE_SIZE,
            ];
        });
    }

    public static function save(string $id, string $groupId, array $orderIds): void
    {
        BlindBoxParty::getDb()->transaction(static function () use ($id, $groupId, $orderIds) {
            $party = self::party($id, true);
            $group = self::findGroup($id, $groupId);
            $orders = self::orders($id, true);
            $members = self::groupMembers($group, $orders);
            $signupDate = self::tableSignupDate($group, $members);
            $issue = self::groupIssue($party, $group, $signupDate);
            if ($issue) {
                throw new ConflictHttpException($issue);
            }

            $selected = [];
            $scheduled = self::scheduledUsers($orders);
            $byId = array_column($orders, null, 'id');
            foreach ($orderIds as $orderId) {
                $order = $byId[$orderId] ?? null;
                if (!$order || !self::active($order) || self::assigned($order)) {
                    throw new ConflictHttpException('所选成员已分组或报名状态有变，请刷新后重新选择。');
                }
                $reason = self::reason($party, $order);
                if ($reason || !self::fits($group, $order, $signupDate)) {
                    throw new ConflictHttpException($reason ?: '所选成员与桌位的场次、报名日期或桌型不一致。');
                }
                $attendance = self::attendanceKey($order);
                if (isset($scheduled[$attendance])) {
                    throw new ConflictHttpException('同一用户在同一场次只能分配到一桌。');
                }
                $scheduled[$attendance] = true;
                $selected[] = $order;
            }
            if (self::seats($members) + self::seats($selected) > self::tableCapacity($party)) {
                throw new ConflictHttpException('所选成员超过桌位剩余容量。');
            }
            $time = self::now();
            foreach ($members as $member) {
                $member->renewCheckinCode($time);
            }
            foreach ($selected as $order) {
                self::assign($order, $group, $time);
            }
        });
    }

    public static function remove(string $id, string $groupId, string $orderId): void
    {
        BlindBoxParty::getDb()->transaction(static function () use ($id, $groupId, $orderId) {
            $party = self::party($id, true);
            $group = self::findGroup($id, $groupId);
            $members = array_column(self::groupMembers($group, self::orders($id, true)), null, 'id');
            $order = $members[$orderId] ?? null;
            if (!$order || $order->checked_in_at) {
                throw new ConflictHttpException('成员已离组、已签到或报名状态有变，无法移除。');
            }
            if (count($members) === 1) {
                $signupDate = self::tableSignupDate($group, $members);
                if ($signupDate !== null && $signupDate !== $group->signup_date
                    && $group->updateAttributes(['signup_date' => $signupDate, 'updated_at' => self::now()]) !== 1) {
                    throw new ServerErrorHttpException('无法保存桌位报名日期。');
                }
            }
            $time = self::now();
            $order->retireCheckinCode($time);
            if ($order->updateAttributes([
                'table_no' => null, 'table_assigned_at' => null, 'checkin_code' => null, 'session_checkin_code' => null,
                'late_minutes' => null, 'updated_at' => $time,
            ] + SignupOrder::venueAttributes(null)) !== 1) {
                throw new ServerErrorHttpException('无法移除该成员。');
            }
            unset($members[$orderId]);
            foreach ($members as $member) {
                $member->renewCheckinCode($time);
            }
        });
    }

    public static function saveLocation(string $id, string $groupId, array $location): void
    {
        self::saveTable($id, $groupId, $location);
    }

    /** Codex：编辑桌位与同步已分组订单在同一事务内完成。 */
    public static function saveTable(string $id, string $groupId, array $attributes): void
    {
        BlindBoxParty::getDb()->transaction(static function () use ($id, $groupId, $attributes) {
            self::party($id, true);
            $group = self::findGroup($id, $groupId);
            $members = self::groupMembers($group, self::orders($id, true));
            $time = self::now();
            $group->updateAttributes($attributes + ['updated_at' => $time]);
            if ($members) {
                SignupOrder::updateAll(SignupOrder::venueAttributes($group) + ['updated_at' => $time], [
                    'id' => array_column($members, 'id'),
                ]);
            }
        });
    }

    /** Codex：保留现有桌的可用席位，并为有剩余报名的场次和桌型开一张空桌。 */
    public static function createTable(string $id, int $expectedTableCount, ?string $sessionKey = null): array
    {
        return BlindBoxParty::getDb()->transaction(static function () use ($id, $expectedTableCount, $sessionKey) {
            $party = self::party($id, true);
            $capacity = self::tableCapacity($party);
            if ($capacity < 1) {
                throw new ConflictHttpException('请先设置有效的每桌人数。');
            }
            $groupsQuery = BlindBoxPartyGroup::find()->forParty($id)->orderBy(['id' => SORT_ASC]);
            if ($sessionKey !== null) {
                [$date, $start] = explode('|', $sessionKey, 2);
                $groupsQuery->andWhere(['event_date' => $date, 'starts_at' => $start ?: null]);
            }
            if ((int) $groupsQuery->count() !== $expectedTableCount) {
                throw new ConflictHttpException('桌子列表已更新，请刷新后再试。');
            }
            $orders = self::orders($id, true);
            $used = self::importTables($party, $orders);
            $groups = $groupsQuery->all();
            if ($sessionKey !== null) {
                $orders = array_filter($orders, static function ($order) use ($sessionKey) {
                    return self::sessionKey($order->event_date, $order->starts_at) === $sessionKey;
                });
            }
            $candidates = self::candidates($party, $orders, $capacity);
            if (!$candidates) {
                throw new ConflictHttpException('暂无符合开桌条件的未分组报名成员。');
            }

            $buckets = $eligible = $vacancies = [];
            foreach ($candidates as $order) {
                $key = self::tableKey($order->event_date, $order->starts_at, $order->table_type, self::signupDate($order));
                $user = self::attendanceKey($order);
                $quantity = (int) $order->quantity;
                $buckets[$key]['order'] = $buckets[$key]['order'] ?? $order;
                $buckets[$key]['users'][$user] = max($buckets[$key]['users'][$user] ?? 0, $quantity);
                $eligible[$user] = max($eligible[$user] ?? 0, $quantity);
            }
            $counts = self::counts($orders);
            if ($groups && $counts['assigned'] + array_sum($eligible) <= max(6, count($groups) * $capacity)) {
                throw new ConflictHttpException('符合条件的报名人数未达到加开下一桌的要求。');
            }
            foreach ($groups as $group) {
                $members = self::groupMembers($group, $orders);
                $signupDate = self::tableSignupDate($group, $members);
                if (!self::groupIssue($party, $group, $signupDate)) {
                    $key = self::tableKey($group->event_date, $group->starts_at, $group->table_type, $signupDate);
                    $vacancies[$key] = ($vacancies[$key] ?? 0) + max(0, $capacity - self::seats($members));
                }
            }
            $first = null;
            $surplus = 0;
            foreach ($buckets as $key => $bucket) {
                $available = array_sum($bucket['users']) - ($vacancies[$key] ?? 0);
                if ($available > $surplus) {
                    $surplus = $available;
                    $first = $bucket['order'];
                }
            }
            if ($first === null) {
                throw new ConflictHttpException('符合条件的未分组成员可安排在现有桌位，请先使用现有空席。');
            }

            // 旧订单和停用桌位仍占用编号，新桌统一使用活动内未使用的数字。
            $numbers = [];
            foreach ($used as $sessionNumbers) {
                $numbers += $sessionNumbers;
            }
            $number = 1;
            while (isset($numbers[$number])) {
                $number++;
            }
            $group = self::createGroup($id, $first->event_date, (string) $number, $first->starts_at, $first->table_type, self::signupDate($first));
            return ['group_id' => (string) $group->id];
        });
    }

    /** Codex：锁定活动和报名，按剩余席位尽量多地分配完整订单。 */
    public static function matchTable(string $id, string $groupId): array
    {
        return BlindBoxParty::getDb()->transaction(static function () use ($id, $groupId) {
            $party = self::party($id, true);
            $group = self::findGroup($id, $groupId);
            $orders = self::orders($id, true);
            $members = self::groupMembers($group, $orders);
            $signupDate = self::tableSignupDate($group, $members);
            $issue = self::groupIssue($party, $group, $signupDate);
            if ($issue) {
                throw new ConflictHttpException($issue);
            }
            $remaining = self::tableCapacity($party) - self::seats($members);
            if ($remaining <= 0) {
                throw new ConflictHttpException('当前桌子已满员。');
            }
            $candidates = self::candidates($party, $orders, $remaining, $group, $signupDate);
            if (!$candidates) {
                return ['assigned' => 0];
            }
            shuffle($candidates);
            $choices = [];
            foreach ($candidates as $index => $order) {
                $choices[self::attendanceKey($order)][$index] = $order;
            }
            $batch = self::seatBatch($choices, $remaining, true);
            if (!$batch) {
                return ['assigned' => 0];
            }
            $time = self::now();
            foreach ($members as $member) {
                $member->renewCheckinCode($time);
            }
            $assigned = 0;
            foreach ($batch as $index) {
                self::assign($candidates[$index], $group, $time);
                $assigned += (int) $candidates[$index]->quantity;
            }
            return ['assigned' => $assigned];
        });
    }

    private static function tableCapacity(BlindBoxParty $party): int
    {
        return min(6, (int) $party->seats_per_table);
    }

    private static function tableKey(string $date, ?string $start, ?string $type, ?string $signupDate): string
    {
        return implode('|', [$date, $start, $type, $signupDate]);
    }

    private static function candidates(BlindBoxParty $party, array $orders, int $remaining, ?BlindBoxPartyGroup $group = null, ?string $signupDate = null): array
    {
        $scheduled = self::scheduledUsers($orders);
        return array_values(array_filter($orders, static function ($order) use ($party, $remaining, $scheduled, $group, $signupDate) {
            return self::active($order) && !self::assigned($order) && (int) $order->quantity <= $remaining
                && !isset($scheduled[self::attendanceKey($order)]) && ($group === null || self::fits($group, $order, $signupDate))
                && self::reason($party, $order) === null;
        }));
    }

    private static function fullTable(array $orders, int $capacity): array
    {
        $choices = [];
        foreach ($orders as $index => $order) {
            $choices[] = [$index => $order];
        }
        return self::seatBatch($choices, $capacity);
    }

    /** Codex：每组选至多一笔完整订单，优先使用最多席位。 */
    private static function seatBatch(array $choices, int $capacity, bool $allowPartial = false): array
    {
        $batches = [0 => []];
        foreach ($choices as $alternatives) {
            $previous = $batches;
            foreach ($alternatives as $index => $order) {
                foreach ($previous as $seats => $batch) {
                    $sum = $seats + (int) $order->quantity;
                    if ($sum > $capacity || isset($batches[$sum])) {
                        continue;
                    }
                    $batches[$sum] = array_merge($batch, [$index]);
                    if ($sum === $capacity) {
                        return $batches[$sum];
                    }
                }
            }
        }
        return $allowPartial ? $batches[max(array_keys($batches))] : [];
    }

    private static function party(string $id, bool $lock = false): BlindBoxParty
    {
        $query = BlindBoxParty::available()->andWhere(['id' => $id]);
        $party = $lock ? $query->oneForUpdate() : $query->one();
        if (!$party) {
            throw new NotFoundHttpException('组局不存在或已删除。');
        }
        return $party;
    }

    private static function orders(string $id, bool $lock = false): array
    {
        $attributes = ['id', 'party_id', 'user_id', 'event_date', 'starts_at', 'table_type', 'quantity',
            'table_no', 'checkin_code', 'session_checkin_code', 'checked_in_at', 'status', 'payment_status',
            'created_at', 'updated_at', 'table_assigned_at', 'venue_address', 'venue_longitude', 'venue_latitude'];
        $query = SignupOrder::find()->select($attributes)->where(['party_id' => $id])
            ->andWhere(['or', ['payment_status' => SignupOrder::PAID, 'status' => 1], ['<>', 'table_no', '']])
            ->orderBy(['created_at' => SORT_ASC, 'id' => SORT_ASC]);
        if ($lock) {
            [$sql, $params] = SignupOrder::getDb()->getQueryBuilder()->build($query);
            $query = SignupOrder::findBySql($sql . ' FOR UPDATE', $params)->noCache();
        }
        return $query->with(['signupUser' => static function ($users) {
            $users->select(['id', 'display_name', 'avatar', 'wx_avatar', 'gender', 'birthday', 'city_code', 'status', 'policy_consent']);
        }])->all();
    }

    private static function active(SignupOrder $order): bool
    {
        return $order->payment_status === SignupOrder::PAID && (int) $order->status === EntityModelStatus::STATUS_ACTIVE;
    }

    private static function assigned(SignupOrder $order): bool
    {
        return $order->table_no !== null && $order->table_no !== '';
    }

    private static function attendanceKey(SignupOrder $order): string
    {
        return implode('|', [$order->event_date, $order->starts_at, $order->user_id]);
    }

    private static function scheduledUsers(array $orders): array
    {
        $scheduled = [];
        foreach ($orders as $order) {
            if (self::active($order) && self::assigned($order)) {
                $scheduled[self::attendanceKey($order)] = true;
            }
        }
        return $scheduled;
    }

    private static function seats(array $orders): int
    {
        return array_sum(array_map(static function ($order) { return (int) $order->quantity; }, $orders));
    }

    private static function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Asia/Shanghai')))->format('Y-m-d H:i:s');
    }

    private static function signupAt(SignupOrder $order): DateTimeImmutable
    {
        return $order->signupCreatedAt();
    }

    private static function signupDate(SignupOrder $order): string
    {
        return self::signupAt($order)->format('Y-m-d');
    }

    private static function numberKey(string $number): string
    {
        return mb_strtolower($number);
    }

    private static function reason(BlindBoxParty $party, SignupOrder $order): ?string
    {
        $user = $order->signupUser;
        if (!$user || !in_array($user->gender, ['male', 'female', 'unknown'], true)) {
            return '性别资料缺失或无法确认';
        }
        if ($order->table_type === BlindBoxPartyTableType::FEMALE && $user->gender !== 'female') {
            return '不符合全女桌条件';
        }
        if ((int) $user->status !== 1 || !$order->canAssignTable($user)) {
            return '报名资料未完善、账号不可用或已签到';
        }
        if (!$party->supportsTableType($order->table_type)) {
            return '当前活动未开放此桌型';
        }
        if ((int) $order->quantity < 1 || (int) $order->quantity > (int) $party->seats_per_table) {
            return '订单人数超出单桌容量';
        }
        return null;
    }

    private static function fits(BlindBoxPartyGroup $group, SignupOrder $order, ?string $signupDate): bool
    {
        return $group->event_date === $order->event_date && $group->starts_at === $order->starts_at
            && $group->table_type === $order->table_type && $signupDate === self::signupDate($order);
    }

    /** Codex：有成员时按实际报名日筛选，空桌沿用记录的报名日。 */
    private static function tableSignupDate(BlindBoxPartyGroup $group, array $members): ?string
    {
        if (!$members) {
            return $group->signup_date;
        }

        $signupDate = self::signupDate(reset($members));
        foreach ($members as $order) {
            if (!self::fits($group, $order, $signupDate)) {
                return null;
            }
        }
        return $signupDate;
    }

    private static function groupIssue(BlindBoxParty $party, BlindBoxPartyGroup $group, ?string $signupDate): ?string
    {
        if (!$signupDate || !$group->table_type) {
            return '历史桌位存在不同报名日、场次或桌型，当前无法补位。';
        }
        if (!$party->supportsTableType($group->table_type)) {
            return '当前活动未开放此桌型。';
        }
        return null;
    }

    private static function groupMembers(BlindBoxPartyGroup $group, array $orders): array
    {
        return array_filter($orders, static function ($order) use ($group) {
            return self::active($order) && self::assigned($order) && $order->event_date === $group->event_date
                && $order->starts_at === $group->starts_at
                && self::numberKey($order->table_no) === self::numberKey($group->table_no);
        });
    }

    private static function findGroup(string $id, string $groupId): BlindBoxPartyGroup
    {
        $group = BlindBoxPartyGroup::find()->forParty($id)->andWhere(['id' => $groupId])->one();
        if (!$group) {
            throw new NotFoundHttpException('当前组局中没有该桌位。');
        }
        return $group;
    }

    /** Codex：导入已有桌位编号；历史异常桌可查看和移除成员。 */
    private static function importTables(BlindBoxParty $party, array $orders): array
    {
        $used = $registered = $legacy = [];
        foreach (BlindBoxPartyGroup::find()->where(['party_id' => $party->id])->all() as $group) {
            $key = self::numberKey($group->table_no);
            $used[$group->event_date][$key] = $registered[$group->event_date][$key] = true;
        }
        foreach ($orders as $order) {
            if (!self::assigned($order)) {
                continue;
            }
            $key = self::numberKey($order->table_no);
            $used[$order->event_date][$key] = true;
            if (self::active($order) && !isset($registered[$order->event_date][$key])) {
                $legacy[$order->event_date][$key][] = $order;
            }
        }
        foreach ($legacy as $session => $tables) {
            foreach ($tables as $members) {
                $first = $members[0];
                $type = $first->table_type;
                $date = self::signupDate($first);
                $start = $first->starts_at;
                foreach ($members as $order) {
                    if ($order->table_type !== $first->table_type) {
                        $type = null;
                    }
                    if (self::signupDate($order) !== self::signupDate($first) || $order->starts_at !== $first->starts_at) {
                        $date = null;
                    }
                }
                self::createGroup((string) $party->id, $session, $first->table_no, $start, $type, $date);
            }
        }
        return $used;
    }

    private static function createGroup(string $id, string $session, string $number, ?string $start, ?string $type, ?string $date): BlindBoxPartyGroup
    {
        $group = new BlindBoxPartyGroup();
        $group->setAttributes([
            'party_id' => $id, 'event_date' => $session, 'table_no' => $number,
            'starts_at' => $start, 'table_type' => $type, 'signup_date' => $date,
        ], false);
        if (!$group->insert(false)) {
            throw new ServerErrorHttpException('无法保存桌位，本次操作已回滚。');
        }
        return $group;
    }

    private static function assign(SignupOrder $order, BlindBoxPartyGroup $group, string $time): void
    {
        if ($order->assignTable($group->table_no, $time, $group) !== 1) {
            throw new ServerErrorHttpException('无法保存分组，本次操作已回滚。');
        }
    }

    private static function counts(array $orders): array
    {
        $counts = ['successful' => 0, 'assigned' => 0, 'pending' => 0];
        foreach ($orders as $order) {
            if (self::active($order)) {
                $counts['successful'] += (int) $order->quantity;
                $counts[self::assigned($order) ? 'assigned' : 'pending'] += (int) $order->quantity;
            }
        }
        return $counts;
    }

    private static function sessionKey(string $date, ?string $start): string
    {
        return $date . '|' . $start;
    }

    /** Codex：配置场次优先显示，另保留有报名或桌位的历史与补位场次。 */
    private static function sessionSummaries(BlindBoxParty $party, array $orders, array $groups): array
    {
        $sessions = [];
        foreach (['starts_at' => '主场次', 'alternate_starts_at' => '第二场', 'extra_starts_at' => '第三场'] as $field => $label) {
            $start = $party->$field;
            if ($start) {
                $key = self::sessionKey(substr($start, 0, 10), $start);
                $sessions[$key] = $sessions[$key] ?? $label;
            }
        }
        $additional = $sessionOrders = $assignedTables = [];
        foreach (array_merge($groups, $orders) as $record) {
            if ($record instanceof SignupOrder && !self::active($record)) {
                continue;
            }
            $key = self::sessionKey($record->event_date, $record->starts_at);
            if (!isset($sessions[$key])) {
                $additional[$key] = $record->starts_at ? '历史场次' : '补位场次';
            }
            if ($record instanceof SignupOrder) {
                $sessionOrders[$key][] = $record;
                if (self::assigned($record)) {
                    $assignedTables[$key][self::numberKey($record->table_no)] = true;
                }
            }
        }
        ksort($additional);
        $result = [];
        foreach ($sessions + $additional as $key => $label) {
            [$date, $start] = explode('|', $key, 2);
            $result[] = ['key' => $key, 'label' => $label, 'event_date' => $date, 'starts_at' => $start ?: null]
                + self::counts($sessionOrders[$key] ?? []) + ['assigned_tables' => count($assignedTables[$key] ?? [])];
        }
        return $result;
    }

    private static function countReason(array &$reasons, string $reason, int $seats): void
    {
        $reasons[$reason] = ($reasons[$reason] ?? 0) + $seats;
    }

    private static function result(BlindBoxParty $party): array
    {
        if ($party->match_completed_at === null) {
            throw new ConflictHttpException('该组局尚未完成一键匹配。');
        }
        return Json::decode($party->match_result);
    }

    private static function member(SignupOrder $order, array $cities): array
    {
        $user = $order->signupUser;
        return [
            'id' => $order->id,
            'name' => $user->display_name ?? null,
            'avatar' => ($user->wx_avatar ?? null) ?: ($user->avatar ?? null),
            'gender' => $user->gender ?? null,
            'birthday' => $user->birthday ?? null,
            'city' => $cities[$user->city_code ?? ''] ?? null,
            'event_date' => $order->event_date,
            'starts_at' => $order->starts_at,
            'table_type_label' => $order->table_type ? BlindBoxPartyTableType::getData($order->table_type, 'label') : null,
            'registered_at' => self::signupAt($order)->format(DATE_ATOM),
            'assigned_at' => $order->table_assigned_at,
            'quantity' => (int) $order->quantity,
            'checked_in' => (bool) $order->checked_in_at,
            'checkin_code' => self::assigned($order) ? $order->issuedCheckinCode() : null,
        ];
    }
}
