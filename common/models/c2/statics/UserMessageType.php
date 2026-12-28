<?php

namespace common\models\c2\statics;

class UserMessageType extends AbstractStaticClass
{
    const SYSTEM = 'sys';
    const MATCH = 'match';
    const TABLE = 'chat';
    const ACTIVITY = 'act';

    public static function getData($id = '', $attr = '')
    {
        $data = [
            self::SYSTEM => ['id' => self::SYSTEM, 'label' => '系统通知'],
            self::MATCH => ['id' => self::MATCH, 'label' => '匹配'],
            self::TABLE => ['id' => self::TABLE, 'label' => '同桌留言'],
            self::ACTIVITY => ['id' => self::ACTIVITY, 'label' => '活动提醒'],
        ];
        if ($id === '') {
            return $data;
        }
        return $attr !== '' ? ($data[$id][$attr] ?? null) : ($data[$id] ?? null);
    }
}
