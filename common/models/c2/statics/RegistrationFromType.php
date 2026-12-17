<?php

namespace common\models\c2\statics;

use Yii;
use yii\helpers\ArrayHelper;

/**
 * RegistrationSrcType
 *
 * @author ben
 */
class RegistrationFromType extends AbstractStaticClass {

    const TYPE_PC = 0;
    const TYPE_MINI = 1;
    protected static $_data;

    /**
     * 
     * @param type $id
     * @param type $attr
     * @return string|array
     */
    public static function getData($id = '', $attr = '') {
        if (is_null(static::$_data)) {
            static::$_data = [
                static::TYPE_PC => ['id' => static::TYPE_PC, 'label' => Yii::t('app.c2', 'PC')],
                static::TYPE_MINI => ['id' => static::TYPE_MINI, 'label' => Yii::t('app.c2', 'Mini App')],
            ];
        }
        if ($id !== '' && !empty($attr)) {
            return static::$_data[$id][$attr];
        }
        if ($id !== '' && empty($attr)) {
            return static::$_data[$id];
        }
        return static::$_data;
    }

    public static function getModelClass($id) {
        return static::getData($id, 'modelClass');
    }

}
