<?php

namespace console\controllers;

use common\models\c2\entity\BlindBoxPartyGroup;
use frontend\models\c2\entity\BlindBoxParty;
use frontend\models\c2\entity\FeUser;
use frontend\models\SignupProfile;
use frontend\models\c2\entity\SignupOrder;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/** Codex：供运营排桌、现场核销及计划任务清理超时订单。 */
class SignupOrderController extends Controller
{
    public function actionAssign(string $id, string $table)
    {
        if (!preg_match('/^[\p{L}\p{N}-]{1,20}$/uD', $table)) {
            return ExitCode::DATAERR;
        }
        $order = SignupOrder::findOne($id);
        if (!$order) {
            return ExitCode::DATAERR;
        }
        return Yii::$app->db->transaction(function () use ($order, $table) {
            Yii::$app->db->createCommand('SELECT id FROM {{%blind_box_party}} WHERE id=:id FOR UPDATE', [':id' => $order->party_id])->queryScalar();
            if (!$order->refresh()) {
                return ExitCode::DATAERR;
            }
            $party = BlindBoxParty::findOne($order->party_id);
            $user = FeUser::findOne($order->user_id);
            if (!$party || $party->match_completed_at !== null || BlindBoxPartyGroup::find()->forParty($order->party_id)->exists()
                || (int) $order->status !== 1
                || ($order->table_no !== null && $order->table_no !== '') || !$order->canAssignTable($user) || (int) $user->status !== 1
                || !in_array($user->gender, ['male', 'female'], true) || !$party->supportsTableType($order->table_type)
                || (int) $order->quantity < 1) {
                $this->stderr("订单无法排桌；活动启用桌位管理后请在匹配详情中调整。\n");
                return ExitCode::DATAERR;
            }
            if (SignupOrder::find()->where([
                'party_id' => $order->party_id, 'event_date' => $order->event_date, 'starts_at' => $order->starts_at,
                'user_id' => $order->user_id, 'payment_status' => SignupOrder::PAID, 'status' => 1,
            ])->andWhere(['<>', 'table_no', ''])->exists()) {
                $this->stderr("同一用户在该场次已分组。\n");
                return ExitCode::DATAERR;
            }
            $seats = SignupOrder::find()->where(['party_id' => $order->party_id, 'event_date' => $order->event_date, 'table_no' => $table,
                'payment_status' => SignupOrder::PAID, 'status' => 1])->andWhere(['<>', 'id', $order->id]);
            foreach ($seats->each() as $member) {
                if ($member->starts_at !== $order->starts_at
                    || $member->signupCreatedAt()->format('Y-m-d') !== $order->signupCreatedAt()->format('Y-m-d')) {
                    $this->stderr("桌位成员的场次或报名日期不一致。\n");
                    return ExitCode::DATAERR;
                }
            }
            if ((clone $seats)->andWhere(['<>', 'table_type', $order->table_type])->exists()) {
                $this->stderr("该桌号已分配给另一种桌型。\n");
                return ExitCode::DATAERR;
            }
            if ((int) $seats->sum('quantity') + (int) $order->quantity > (int) $party->seats_per_table) {
                $this->stderr("桌位不足。\n");
                return ExitCode::DATAERR;
            }
            if ($order->assignTable($table, SignupOrder::beijingTime()->format('Y-m-d H:i:s')) !== 1) {
                return ExitCode::DATAERR;
            }
            $this->stdout("已完成排桌。\n");
            return ExitCode::OK;
        });
    }

    public function actionQueue(string $partyId, string $date)
    {
        foreach (SignupOrder::find()->alias('orders')->innerJoin('{{%fe_user}} users', 'users.id=orders.user_id')
            ->select(['orders.id', 'orders.table_type', 'orders.quantity', 'orders.table_no', 'users.gender'])
            ->where(['orders.party_id' => $partyId, 'orders.event_date' => $date, 'orders.payment_status' => SignupOrder::PAID])
            ->andWhere(SignupProfile::completedUsersCondition())
            ->andWhere(['or', ['<>', 'orders.table_type', 'female'], ['users.gender' => 'female']])
            ->orderBy('orders.created_at')->asArray()->each() as $row) {
            $this->stdout(implode("\t", $row) . "\n");
        }
        return ExitCode::OK;
    }

    /** Codex：指定活动与开场时间可区分同一天不同场次复用的四位码。 */
    public function actionCheckIn(string $code, ?string $partyId = null, ?string $startsAt = null)
    {
        $code = strtoupper($code);
        if (!preg_match('/\A[A-Z0-9-]{1,12}\z/', $code)) {
            $this->stderr("签到凭证格式无效。\n");
            return ExitCode::DATAERR;
        }
        $now = SignupOrder::beijingTime();
        $query = SignupOrder::find()->where(['event_date' => $now->format('Y-m-d'),
            'payment_status' => SignupOrder::PAID, 'status' => 1])->andWhere(['<>', 'table_no', ''])
            ->andWhere(['or', ['session_checkin_code' => $code], ['session_checkin_code' => null, 'checkin_code' => $code]]);
        if ($partyId !== null) {
            $query->andWhere(['party_id' => $partyId]);
        }
        if ($startsAt !== null) {
            $query->andWhere(['starts_at' => $startsAt === 'today' ? null : $startsAt]);
        }
        $orders = $query->limit(2)->all();
        if (count($orders) > 1) {
            $this->stderr("多个场次使用了该签到码，请同时指定活动 ID 及开场时间（补位场次填 today）。\n");
            return ExitCode::DATAERR;
        }
        $order = $orders[0] ?? null;
        if (!$order || $order->presentation()['checkinCode'] !== $code) {
            $this->stderr("签到凭证无效或已核销。\n");
            return ExitCode::DATAERR;
        }
        $time = $now->format('Y-m-d H:i:s');
        $count = SignupOrder::updateAll(['checked_in_at' => $time, 'updated_at' => $time],
            ['id' => $order->id, 'checked_in_at' => null, 'checkin_code' => $order->checkin_code,
                'session_checkin_code' => $order->session_checkin_code, 'table_no' => $order->table_no,
                'status' => 1, 'payment_status' => SignupOrder::PAID]);
        if (!$count) {
            return ExitCode::DATAERR;
        }
        $this->stdout("签到成功。\n");
        return ExitCode::OK;
    }

    public function actionReconcile()
    {
        $failed = false;
        $orders = SignupOrder::find()->where(['payment_status' => SignupOrder::PENDING])
            ->andWhere(['<=', 'expires_at', SignupOrder::beijingTime()->format('Y-m-d H:i:s')])
            ->orderBy('expires_at')->each(50);
        foreach ($orders as $order) {
            try {
                $order->refreshPayment();
            } catch (\Throwable $error) {
                $failed = true;
                $this->stderr($order->id . " 支付状态未核实。\n");
            }
        }
        return $failed ? ExitCode::UNAVAILABLE : ExitCode::OK;
    }
}
