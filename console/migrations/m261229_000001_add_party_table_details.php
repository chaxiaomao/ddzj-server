<?php

use yii\db\Expression;
use yii\db\Migration;

class m261229_000001_add_party_table_details extends Migration
{
    public function up()
    {
        $table = '{{%blind_box_party_group}}';
        $this->addColumn($table, 'table_name', $this->string(100)->comment('桌位名称'));
        $this->addColumn($table, 'remark', $this->string(500)->comment('运营备注'));
        $this->addColumn($table, 'venue_publish_now', $this->tinyInteger()->notNull()->defaultValue(0)->comment('已揭晓的订单可立即查看本桌地点'));

        $this->createTable('{{%signup_retired_code}}', [
            'party_id' => $this->bigInteger()->notNull()->comment('组局活动 ID'),
            'event_date' => $this->date()->notNull()->comment('场次日期，北京时间'),
            'checkin_session' => $this->dateTime()->notNull()->comment('签到场次，补位场次使用固定值'),
            'code' => $this->char(4)->notNull()->comment('已作废的四位签到码'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('记录状态'),
            'created_at' => $this->dateTime()->notNull()->defaultValue(new Expression('CURRENT_TIMESTAMP'))->comment('创建时间'),
            'updated_at' => $this->dateTime()->notNull()->defaultValue(new Expression('CURRENT_TIMESTAMP'))->comment('更新时间'),
            'PRIMARY KEY ([[party_id]], [[event_date]], [[checkin_session]], [[code]])',
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public function down()
    {
        echo "该迁移保存桌位信息及已作废的签到码，无法自动回退。\n";
        return false;
    }
}
