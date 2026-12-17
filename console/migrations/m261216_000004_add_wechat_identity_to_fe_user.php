<?php

use yii\db\Migration;

/** Codex：为已有前端用户表增加微信身份，旧用户的微信字段保留为空。 */
class m261216_000004_add_wechat_identity_to_fe_user extends Migration
{
    public function up()
    {
        $table = $this->db->quoteSql('{{%fe_user}}');
        // 单条 ALTER 保证 MySQL 在唯一索引建立失败时不会只留下部分字段。
        $this->execute("ALTER TABLE $table
            ADD COLUMN wx_openid VARBINARY(128) NULL COMMENT '微信小程序 OpenID',
            ADD COLUMN wx_unionid VARBINARY(128) NULL COMMENT '微信开放平台 UnionID',
            ADD UNIQUE INDEX ux_fe_user_wx_openid (wx_openid),
            ADD UNIQUE INDEX ux_fe_user_username (username)");
    }

    public function down()
    {
        echo "回滚会丢失微信用户与 OpenID 的绑定，请先迁移绑定数据。\n";
        return false;
    }
}
