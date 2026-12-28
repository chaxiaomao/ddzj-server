<?php

use yii\db\Expression;
use yii\db\Migration;

class m261227_000001_add_party_matching extends Migration
{
    public function up()
    {
        $this->addColumn('{{%blind_box_party}}', 'match_completed_at', $this->dateTime()->comment('一键匹配完成时间，北京时间'));
        $this->addColumn('{{%blind_box_party}}', 'match_result', $this->text()->comment('首次一键匹配结果 JSON'));
        $this->addColumn('{{%signup_order}}', 'table_assigned_at', $this->dateTime()->comment('加入分组的时间，北京时间，历史未知时为空'));
        $this->createTable('{{%blind_box_party_group}}', [
            'id' => $this->bigPrimaryKey()->comment('分组 ID'),
            'party_id' => $this->bigInteger()->notNull()->comment('组局活动 ID'),
            'event_date' => $this->date()->notNull()->comment('场次日期，北京时间'),
            'starts_at' => $this->dateTime()->comment('场次开场时间，北京时间'),
            'table_no' => $this->string(40)->notNull()->comment('场次内桌号，与报名订单关联'),
            'table_type' => $this->string(16)->comment('桌型，历史混桌时为空'),
            'signup_date' => $this->date()->comment('同桌报名日期，北京时间，历史跨日时为空'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('记录状态'),
            'created_at' => $this->dateTime()->notNull()->defaultValue(new Expression('CURRENT_TIMESTAMP'))->comment('创建时间'),
            'updated_at' => $this->dateTime()->notNull()->defaultValue(new Expression('CURRENT_TIMESTAMP'))->comment('更新时间'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->createIndex('ux_party_group_table', '{{%blind_box_party_group}}', ['party_id', 'event_date', 'table_no'], true);
    }

    public function down()
    {
        $this->dropTable('{{%blind_box_party_group}}');
        $this->dropColumn('{{%signup_order}}', 'table_assigned_at');
        $this->dropColumn('{{%blind_box_party}}', 'match_result');
        $this->dropColumn('{{%blind_box_party}}', 'match_completed_at');
    }
}
