<?php

use yii\db\Expression;
use yii\db\Migration;

class m261217_000001_create_signup_orders extends Migration
{
    /** Codex：保存报名、实付、支付回执和入场进度。 */
    public function up()
    {
        $now = new Expression('CURRENT_TIMESTAMP');
        $this->createTable('{{%signup_order}}', [
            'id' => $this->string(32)->notNull()->comment('商户订单号'),
            'user_id' => $this->bigInteger()->notNull()->comment('前端用户 ID'),
            'party_id' => $this->bigInteger()->notNull()->comment('组局活动 ID'),
            'request_id' => $this->string(64)->notNull()->comment('重复提交识别号'),
            'title' => $this->string(120)->notNull()->comment('活动标题快照'),
            'city_code' => $this->string(6)->notNull()->comment('活动城市'),
            'event_date' => $this->date()->notNull()->comment('场次日期，北京时间'),
            'date_option' => $this->string(32)->notNull()->comment('报名选中的日期选项'),
            'starts_at' => $this->dateTime()->comment('场次开场时间，北京时间'),
            'table_type' => $this->string(16)->notNull()->comment('桌型'),
            'quantity' => $this->smallInteger()->unsigned()->notNull()->comment('报名人数'),
            'price_fen' => $this->integer()->unsigned()->notNull()->comment('优惠前金额，分'),
            'discount_fen' => $this->integer()->unsigned()->notNull()->comment('优惠金额，分'),
            'coupon_id' => $this->string(32)->comment('已选优惠券'),
            'total_fen' => $this->integer()->unsigned()->notNull()->comment('应付金额，分'),
            'payment_status' => $this->string(16)->notNull()->defaultValue('pending')->comment('pending、paid 或 closed'),
            'payment_request' => $this->text()->comment('微信预支付请求摘要'),
            'payment_response' => $this->text()->comment('微信预支付响应摘要'),
            'payment_result' => $this->text()->comment('微信支付结果摘要'),
            'prepay_id' => $this->string(128)->comment('微信预支付交易会话'),
            'transaction_id' => $this->string(64)->comment('微信交易号'),
            'expires_at' => $this->dateTime()->notNull()->comment('支付有效期，北京时间'),
            'paid_at' => $this->dateTime()->comment('服务端确认支付时间'),
            'profile_at' => $this->dateTime()->comment('进入匹配的资料确认时间'),
            'table_no' => $this->string(40)->comment('匹配分桌编号'),
            'checkin_code' => $this->string(12)->comment('一次性签到码'),
            'checked_in_at' => $this->dateTime()->comment('现场核销时间'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('记录状态'),
            'created_at' => $this->dateTime()->notNull()->defaultValue($now)->comment('创建时间'),
            'updated_at' => $this->dateTime()->notNull()->defaultValue($now)->comment('更新时间'),
            'PRIMARY KEY ([[id]])',
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->createIndex('ux_signup_request', '{{%signup_order}}', ['user_id', 'request_id'], true);
        $this->createIndex('ux_signup_checkin', '{{%signup_order}}', 'checkin_code', true);
        $this->createIndex('idx_signup_seats', '{{%signup_order}}', ['party_id', 'event_date', 'payment_status']);
        $this->createIndex('idx_signup_expiry', '{{%signup_order}}', ['payment_status', 'expires_at']);
        $this->addColumn('{{%fe_user}}', 'gender', $this->string(12)->comment('匹配性别 female 或 male'));
        $this->addColumn('{{%fe_user}}', 'birthday', $this->date()->comment('出生日期'));
        $this->addColumn('{{%fe_user}}', 'city_code', $this->string(6)->comment('所在城市编码'));
        $this->addColumn('{{%fe_user}}', 'policy_consent', $this->text()->comment('已同意的协议版本及时间'));
        $this->addColumn('{{%blind_box_party}}', 'venue_address', $this->string(255)->comment('付费报名且到揭晓时间后可见的地址'));
        $this->addColumn('{{%blind_box_party}}', 'match_reveal_hours', $this->smallInteger()->unsigned()->notNull()->defaultValue(48)->comment('匹配提前揭晓小时数'));
    }
}
