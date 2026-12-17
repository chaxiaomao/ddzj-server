<?php

namespace common\traits;

trait TranslationTrait
{
    static $modelMainLang = 'zh-CN';

    public function __get($name)
    {
        // if (!in_array($name, $this->translationAttributes) && !isset($this->_models[$name])) {
        //     return parent::__get($name);
        // }
        // if (isset($this->_models[$name])) {
        //     return $this->_models[$name];
        // }

        if ((php_sapi_name() === 'cli')) {
            return parent::__get($name);
        }
        $languages = \Yii::$app->params['config']['languages'];
        $current = \Yii::$app->request->get('language', \Yii::$app->language);

        // if (static::$modelMainLang == $current) {
        //     return parent::__get($name);
        // }
        $languages = array_map(function ($language) {
            return strtolower($language);
        }, $languages);

        // if (in_array($current, $languages)) {
        if (in_array(strtolower($current), $languages)) {
            $model = $this->getTranslationModel($current);
            /// 不能 hasAttributes or property_exist
            if (isset($model->attributes[$name])) {
                return $model->$name;
            }
        }

        return parent::__get($name);
    }

}