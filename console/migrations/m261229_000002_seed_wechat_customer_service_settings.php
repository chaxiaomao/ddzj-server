<?php

use common\models\c2\statics\ConfigType;
use yii\db\Expression;
use yii\db\Migration;

/** Codex：将小程序客服入口配置迁移到统一配置表。 */
class m261229_000002_seed_wechat_customer_service_settings extends Migration
{
    private const URL_CODE = 'wechat_customer_service_url';
    private const CORP_ID_CODE = 'wechat_customer_service_corp_id';

    public function safeUp()
    {
        $now = new Expression('CURRENT_TIMESTAMP');
        $this->batchInsert('{{%config}}',
            ['code', 'type', 'label', 'default_value', 'custom_value', 'memo', 'status', 'created_at', 'updated_at'],
            [
                [self::URL_CODE, ConfigType::TYPE_FREQUENCY, '企业微信客服链接',
                    'https://work.weixin.qq.com/ca/cawcdef01500ca106f', '', '小程序客服会话链接', 1, $now, $now],
                [self::CORP_ID_CODE, ConfigType::TYPE_FREQUENCY, '企业微信企业 ID',
                    'wwc32862043ea4cd39', '', '企业微信客服所属企业 ID', 1, $now, $now],
            ]
        );
        Yii::$app->settings->cleanupCache();
    }

    public function safeDown()
    {
        $this->delete('{{%config}}', ['code' => [self::URL_CODE, self::CORP_ID_CODE]]);
        Yii::$app->settings->cleanupCache();
    }
}
