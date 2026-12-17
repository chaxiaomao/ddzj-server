<?php

namespace common\models\c2\entity;

use Yii;

/**
 * This is the model class for table "{{%log}}".
 *
 * @property integer $id
 * @property integer $level
 * @property string $category
 * @property double $log_time
 * @property string $prefix
 * @property string $message
 */
class C2Log extends \cza\base\models\ActiveRecord
{
    /** Codex：直接记录已去除敏感数据的错误摘要，数据库故障时保留系统日志。 */
    public static function recordError(string $category, string $message): void
    {
        try {
            static::getDb()->createCommand()->insert(static::tableName(), [
                'level' => \yii\log\Logger::LEVEL_ERROR,
                'category' => $category,
                'log_time' => microtime(true),
                'message' => $message,
            ])->execute();
        } catch (\Throwable $error) {
            error_log($category . ': ' . $message);
        }
    }

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return '{{%log}}';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['level'], 'integer'],
            [['log_time'], 'number'],
            [['prefix', 'message'], 'string'],
            [['category'], 'string', 'max' => 255],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app.c2', 'ID'),
            'level' => Yii::t('app.c2', 'Level'),
            'category' => Yii::t('app.c2', 'Category'),
            'log_time' => Yii::t('app.c2', 'Log Time'),
            'prefix' => Yii::t('app.c2', 'Prefix'),
            'message' => Yii::t('app.c2', 'Message'),
        ];
    }

    /**
     * @inheritdoc
     * @return \common\models\c2\query\C2LogQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new \common\models\c2\query\C2LogQuery(get_called_class());
    }
    
    /**
    * setup default values
    **/
    public function loadDefaultValues($skipIfSet = true) {
        parent::loadDefaultValues($skipIfSet);
    }

}
