<?php

use yii\db\Expression;
use yii\db\Migration;

/** Codex：建立城市组局活动及近期列表索引。 */
class m261216_000001_create_blind_box_party_table extends Migration
{
    public function safeUp()
    {
        $now = new Expression('CURRENT_TIMESTAMP');
        $this->createTable('{{%blind_box_party}}', [
            'id' => $this->bigPrimaryKey()->comment('组局活动 ID'),
            'city_code' => $this->string(6)->notNull()->comment('城市行政区划编码'),
            'city_name' => $this->string(32)->notNull()->comment('城市名称'),
            'kind' => $this->string(12)->notNull()->comment('活动类型 wine 或 dinner'),
            'title' => $this->string(120)->notNull()->comment('组局活动名称'),
            'eyebrow' => $this->string(100)->notNull()->defaultValue('BLIND BOX · 盲盒社交')->comment('头图眉题'),
            'subtitle' => $this->string(255)->notNull()->defaultValue('')->comment('头图副标题'),
            'cover_url' => $this->string(500)->comment('活动封面地址'),
            'starts_at' => $this->dateTime()->notNull()->comment('主要场次时间，使用北京时间'),
            'alternate_starts_at' => $this->dateTime()->comment('第二场次时间，使用北京时间'),
            'extra_starts_at' => $this->dateTime()->comment('第三场次时间，使用北京时间'),
            'today_bookable' => $this->tinyInteger()->notNull()->defaultValue(0)->comment('是否开放今天补位'),
            'duration_note' => $this->string(255)->notNull()->defaultValue('')->comment('活动时长提示'),
            'venue_title' => $this->string(255)->notNull()->comment('公开展示的活动位置'),
            'venue_unlock_hours' => $this->smallInteger()->unsigned()->comment('提前揭晓地址的小时数，空值不展示'),
            'venue_note' => $this->string(255)->notNull()->defaultValue('')->comment('地址补充说明'),
            'seats_per_table' => $this->smallInteger()->unsigned()->notNull()->defaultValue(6)->comment('每桌人数'),
            'table_types' => $this->text()->notNull()->comment('可选桌型 JSON 数组 balance 或 female'),
            'fee_fen' => $this->integer()->unsigned()->notNull()->comment('单人费用，单位分'),
            'fee_label' => $this->string(120)->notNull()->defaultValue('报名费')->comment('费用名称'),
            'fee_items' => $this->text()->comment('费用说明 JSON 数组'),
            'capacity' => $this->smallInteger()->unsigned()->notNull()->defaultValue(6)->comment('每场报名名额'),
            'enrolled_count' => $this->smallInteger()->unsigned()->notNull()->defaultValue(0)->comment('每场展示的报名人数'),
            'tags' => $this->text()->comment('列表标签 JSON 数组'),
            'how_to_html' => $this->text()->comment('活动玩法富文本'),
            'free_cancellation_hours' => $this->smallInteger()->unsigned()->notNull()->defaultValue(28)->comment('免费取消的提前小时数'),
            'party_sizes' => $this->text()->comment('可预约人数 JSON 数组，缺省为 1 和 2'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('状态，1 为公开'),
            'created_at' => $this->dateTime()->notNull()->defaultValue($now)->comment('创建时间'),
            'updated_at' => $this->dateTime()->notNull()->defaultValue($now)->comment('更新时间'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->createIndex('idx_blind_box_party_city_status_date', '{{%blind_box_party}}', ['city_code', 'status', 'starts_at', 'id']);
        $this->addCommentOnTable('{{%blind_box_party}}', '城市组局活动');
    }

    public function safeDown()
    {
        $this->dropTable('{{%blind_box_party}}');
    }
}
