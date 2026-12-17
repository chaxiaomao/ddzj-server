<?php

namespace common\models\c2\statics;

/** Codex：组局类型的存储值和首页筛选文案。 */
class BlindBoxPartyKindType extends AbstractStaticClass
{
    const TYPE_WINE = 'wine';
    const TYPE_DINNER = 'dinner';

    protected static $_data;

    public static function getData($id = '', $attr = '')
    {
        if (is_null(static::$_data)) {
            static::$_data = [
                static::TYPE_WINE => ['id' => static::TYPE_WINE, 'label' => '盲盒酒局'],
                static::TYPE_DINNER => ['id' => static::TYPE_DINNER, 'label' => '饭局'],
            ];
        }
        if ($id !== '' && !empty($attr)) {
            return static::$_data[$id][$attr] ?? null;
        }
        if ($id !== '') {
            return static::$_data[$id] ?? null;
        }
        return static::$_data;
    }
}
