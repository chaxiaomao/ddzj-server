<?php

namespace frontend\models;

use common\models\c2\entity\UserMessage;
use common\models\c2\statics\UserMessageType;
use frontend\models\c2\entity\BlindBoxParty;
use frontend\models\c2\entity\FeUser;
use frontend\models\c2\entity\SignupOrder;
use yii\web\BadRequestHttpException;
use yii\web\ConflictHttpException;

class SignupAttendance
{
    /** Codex：与后台分桌使用同一活动锁，确保晚到消息只发给发送时仍在同桌的用户。 */
    public static function notifyLate(SignupOrder $order, FeUser $user, $minutes): array
    {
        if (!in_array($minutes, [5, 15, 30, 60], true)) {
            throw new BadRequestHttpException('请选择有效的预计晚到时间');
        }

        return SignupOrder::getDb()->transaction(static function () use ($order, $user, $minutes) {
            $party = BlindBoxParty::find()->where(['id' => $order->party_id])->oneForUpdate();
            if (!$party) {
                throw new ConflictHttpException('该活动已不可用');
            }
            $order = SignupOrder::find()->where(['id' => $order->id, 'user_id' => $user->id])->oneForUpdate();
            $now = SignupOrder::beijingTime();
            if (!$order || !SignupProfile::isComplete($user)
                || !$order->acceptsLateNotice($now, (int) $party->match_reveal_hours)) {
                throw new ConflictHttpException('活动当天、签到前才能通知同桌');
            }

            $peers = $order->peerOrders()->select(['id' => 'orders.id', 'userId' => 'orders.user_id'])
                ->orderBy(['orders.id' => SORT_DESC])->asArray()->all();
            $recipients = array_column($peers, 'id', 'userId');
            if (!$recipients) {
                throw new ConflictHttpException('当前桌暂无可通知的同桌');
            }

            $time = $now->format('Y-m-d H:i:s');
            $name = $user->display_name ?: '一位同桌';
            $changed = (int) $order->late_minutes !== $minutes;
            foreach ($recipients as $recipient => $recipientOrder) {
                UserMessage::publish($recipient, [
                    'type' => UserMessageType::TABLE,
                    'title' => '同桌晚到通知',
                    'content' => sprintf('%s预计晚到 %d 分钟。', $name, $minutes),
                    'payload' => ['orderId' => (string) $recipientOrder, 'view' => 'checkin', 'minutes' => $minutes],
                ], $time, 'late:' . $order->id . ':' . $order->table_no, $changed);
            }
            if ($changed) {
                $order->updateAttributes(['late_minutes' => $minutes, 'updated_at' => $time]);
            }
            return ['minutes' => $minutes, 'recipients' => count($recipients)];
        });
    }
}
