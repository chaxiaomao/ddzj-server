<?php

namespace common\models\c2\statics;

/** Codex：定义组局桌型及客户端展示文字。 */
class BlindBoxPartyTableType extends AbstractStaticClass
{
    const BALANCE = 'balance';
    const FEMALE = 'female';

    public static function getData($id = '', $attr = '')
    {
        $data = [
            self::BALANCE => ['id' => self::BALANCE, 'label' => '男女平衡桌', 'note' => '理想 3:3'],
            self::FEMALE => ['id' => self::FEMALE, 'label' => '全女桌', 'note' => '仅限女生'],
        ];
        if ($id === '') {
            return $data;
        }
        return $attr === '' ? ($data[$id] ?? null) : ($data[$id][$attr] ?? null);
    }
}
