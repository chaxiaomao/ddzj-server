<?php

use yii\db\Migration;

class m261227_000002_add_party_table_location extends Migration
{
    public function up()
    {
        $orders = '{{%signup_order}}';
        $groups = '{{%blind_box_party_group}}';
        foreach ([$groups, $orders] as $table) {
            $this->addColumn($table, 'venue_address', $this->string(255)->comment('分桌活动地点'));
            $this->addColumn($table, 'venue_longitude', $this->decimal(9, 6)->comment('分桌地点 GCJ-02 经度'));
            $this->addColumn($table, 'venue_latitude', $this->decimal(8, 6)->comment('分桌地点 GCJ-02 纬度'));
        }
        $this->execute("ALTER TABLE {{%blind_box_party}} ALTER COLUMN venue_title SET DEFAULT ''");
        $this->addColumn($orders, 'session_checkin_code', $this->char(4)->comment('新发的四位数字签到码'));
        $this->execute("ALTER TABLE $orders ADD COLUMN checkin_session datetime
            GENERATED ALWAYS AS (COALESCE(starts_at, '1000-01-01 00:00:00')) STORED COMMENT '签到场次，补位场次使用固定值'");
        $this->createIndex('ux_signup_session_checkin', $orders, ['party_id', 'event_date', 'checkin_session', 'session_checkin_code'], true);
    }

    public function down()
    {
        $orders = '{{%signup_order}}';
        $groups = '{{%blind_box_party_group}}';
        foreach ([$groups, $orders] as $table) {
            if ((new \yii\db\Query())->from($table)->andWhere(['not', ['venue_address' => null]])->exists($this->db)) {
                echo "已有桌位地点写入，取消回退以保留数据。\n";
                return false;
            }
        }
        if ((new \yii\db\Query())->from($orders)->andWhere(['not', ['session_checkin_code' => null]])->exists($this->db)) {
            echo "已有四位签到码发放，取消回退以保留凭证。\n";
            return false;
        }

        $this->dropIndex('ux_signup_session_checkin', $orders);
        $this->dropColumn($orders, 'checkin_session');
        $this->dropColumn($orders, 'session_checkin_code');
        foreach ([$orders, $groups] as $table) {
            foreach (['venue_latitude', 'venue_longitude', 'venue_address'] as $column) {
                $this->dropColumn($table, $column);
            }
        }
        $this->execute('ALTER TABLE {{%blind_box_party}} ALTER COLUMN venue_title DROP DEFAULT');
    }
}
