<?php

namespace console\controllers;

use common\models\c2\entity\BlindBoxParty;
use common\models\c2\entity\UserMessage;
use common\models\c2\statics\UserMessageType;
use frontend\models\c2\entity\SignupOrder;
use frontend\models\c2\entity\FeUser;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Expression;

class SignupNoticeController extends Controller
{
    /** Codex：由容器定时调用，按北京时间生成揭晓及开场站内通知。 */
    public function actionRun()
    {
        $now = SignupOrder::beijingTime();
        $time = $now->format('Y-m-d H:i:s');
        $failed = false;
        $candidates = SignupOrder::find()->alias('orders')
            ->innerJoin(['party' => BlindBoxParty::tableName()], 'party.id = orders.party_id')
            ->where(['orders.status' => 1, 'orders.payment_status' => SignupOrder::PAID])
            ->andWhere(['<>', 'orders.table_no', ''])
            ->andWhere(['>=', 'orders.event_date', $now->format('Y-m-d')])
            ->andWhere(['<=', new Expression('DATE_SUB(COALESCE(orders.starts_at, orders.event_date), INTERVAL party.match_reveal_hours HOUR)'), $time]);
        $partyIds = (clone $candidates)->select('orders.party_id')->distinct()->column();

        foreach ($partyIds as $partyId) {
            try {
                SignupOrder::getDb()->transaction(static function () use ($partyId, $candidates, $now, $time) {
                    // 使用同一活动行锁，避免向已离桌的用户生成新通知。
                    if (!BlindBoxParty::find()->where(['id' => $partyId])->oneForUpdate()) {
                        return;
                    }
                    $orders = (clone $candidates)->select('orders.*')->andWhere(['orders.party_id' => $partyId])
                        ->innerJoin(['users' => FeUser::tableName()], 'users.id = orders.user_id')
                        ->andWhere(['users.status' => 1])->andWhere(['<>', 'users.policy_consent', ''])->all();
                    foreach ($orders as $order) {
                        self::publishOrderNotices($order, $now, $time);
                    }
                });
            } catch (\Throwable $error) {
                $failed = true;
                $this->stderr('场次通知未生成，活动 ID：' . $partyId . '。' . $error->getMessage() . "\n");
            }
        }
        return $failed ? ExitCode::UNAVAILABLE : ExitCode::OK;
    }

    private static function publishOrderNotices(SignupOrder $order, \DateTimeImmutable $now, string $time): void
    {
        UserMessage::publish($order->user_id, [
            'type' => UserMessageType::MATCH,
            'title' => '同桌已揭晓',
            'content' => '「' . $order->title . '」的匹配结果已公布，快来看看你的同桌。',
            'payload' => ['orderId' => $order->id, 'view' => 'reveal'],
        ], $time, 'match:' . $order->id);

        if ($order->starts_at && !$order->checked_in_at && $now <= $order->eventStart()
            && $now >= $order->eventStart()->modify('-24 hours')) {
            UserMessage::publish($order->user_id, [
                'type' => UserMessageType::ACTIVITY,
                'title' => '活动开始提醒',
                'content' => '「' . $order->title . '」将于 ' . $order->eventStart()->format('m月d日 H:i') . ' 开始，请按时到店。',
                'payload' => ['orderId' => $order->id, 'view' => 'checkin'],
            ], $time, 'start:' . $order->id);
        }
    }
}
