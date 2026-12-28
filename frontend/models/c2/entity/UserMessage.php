<?php

namespace frontend\models\c2\entity;

use yii\helpers\Json;

class UserMessage extends \common\models\c2\entity\UserMessage
{
    public function presentation(): array
    {
        $payload = $this->payload ? Json::decode($this->payload, true) : [];
        $orderId = $payload['orderId'] ?? null;
        $view = $payload['view'] ?? null;
        return [
            'id' => (string) $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'content' => $this->content,
            'read' => $this->read_at !== null,
            'time' => SignupOrder::beijingTime($this->updated_at)->format(DATE_ATOM),
            'action' => is_string($orderId) && in_array($view, ['reveal', 'checkin'], true)
                ? ['orderId' => $orderId, 'view' => $view] : null,
        ];
    }
}
