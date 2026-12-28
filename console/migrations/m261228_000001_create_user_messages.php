<?php

use yii\db\Expression;
use yii\db\Migration;

class m261228_000001_create_user_messages extends Migration
{
    /** Codex：站内通知采用每个收件人一条记录，重复任务可安全重跑。 */
    public function up()
    {
        $now = new Expression('CURRENT_TIMESTAMP');
        $this->createTable('{{%user_message}}', [
            'id' => $this->bigPrimaryKey()->comment('消息 ID'),
            'user_id' => $this->bigInteger()->notNull()->comment('收件人用户 ID'),
            'type' => $this->string(24)->notNull()->comment('消息分类'),
            'title' => $this->string(120)->notNull()->comment('标题'),
            'content' => $this->text()->notNull()->comment('正文'),
            'payload' => $this->text()->comment('推送扩展数据，JSON'),
            'dedupe_key' => $this->string(96)->comment('同一收件人的业务防重键'),
            'read_at' => $this->dateTime()->comment('阅读时间，北京时间'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('记录状态'),
            'created_at' => $this->dateTime()->notNull()->defaultValue($now)->comment('创建时间'),
            'updated_at' => $this->dateTime()->notNull()->defaultValue($now)->comment('更新时间'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->createIndex('ux_message_recipient_key', '{{%user_message}}', ['user_id', 'dedupe_key'], true);
        $this->createIndex('idx_message_inbox', '{{%user_message}}', ['user_id', 'status', 'updated_at', 'id']);
        $this->createIndex('idx_message_unread', '{{%user_message}}', ['user_id', 'status', 'read_at']);
        $this->addColumn('{{%signup_order}}', 'late_minutes',
            $this->tinyInteger()->unsigned()->comment('同桌晚到通知的预计分钟数'));
    }

    public function down()
    {
        echo "该迁移保存用户站内消息，无法自动回退。\n";
        return false;
    }
}
