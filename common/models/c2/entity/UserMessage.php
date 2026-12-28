<?php

namespace common\models\c2\entity;

use common\models\c2\query\UserMessageQuery;
use common\models\c2\statics\UserMessageType;
use InvalidArgumentException;
use yii\helpers\Json;
use yii\db\ActiveRecord;

class UserMessage extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%user_message}}';
    }

    public static function find()
    {
        return new UserMessageQuery(static::class);
    }

    /** Codex：后台及任务共用标题、正文、分类及 JSON 扩展数据；提供防重键时可重试。 */
    public static function publish($userId, array $notification, string $time, ?string $key = null, bool $replace = false): void
    {
        $type = $notification['type'] ?? UserMessageType::SYSTEM;
        if (!UserMessageType::getData($type)) {
            throw new InvalidArgumentException('未知消息分类');
        }
        $attributes = [
            'user_id' => $userId,
            'type' => $type,
            'title' => $notification['title'],
            'content' => $notification['content'] ?? $notification['text'],
            'payload' => Json::encode($notification['payload'] ?? []),
            'dedupe_key' => $key,
            'created_at' => $time,
            'updated_at' => $time,
        ];
        $updates = array_intersect_key($attributes, array_flip(['type', 'title', 'content', 'payload', 'updated_at']));
        static::getDb()->createCommand()->upsert(static::tableName(), $attributes,
            $replace ? $updates + ['read_at' => null] : false)->execute();
    }
}
