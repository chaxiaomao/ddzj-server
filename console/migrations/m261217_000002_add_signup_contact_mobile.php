<?php

use yii\db\Migration;

class m261217_000002_add_signup_contact_mobile extends Migration
{
    /** Codex：手工输入的联系号码只用于本订单。 */
    public function up()
    {
        $this->addColumn('{{%signup_order}}', 'contact_mobile',
            $this->string(24)->comment('订单联系手机号，不代表已完成微信验证'));
    }
}