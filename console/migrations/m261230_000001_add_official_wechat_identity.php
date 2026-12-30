<?php

use yii\db\Migration;

/** Codex：公众号与小程序的 OpenID 分别存储，并通过 UnionID 查找同一账户。 */
class m261230_000001_add_official_wechat_identity extends Migration
{
    public function up()
    {
        $table = $this->db->quoteSql('{{%fe_user}}');
        $this->execute("ALTER TABLE $table
            ADD COLUMN gzh_openid VARBINARY(128) NULL COMMENT '微信公众号 OpenID',
            ADD UNIQUE INDEX ux_fe_user_gzh_openid (gzh_openid),
            ADD INDEX ix_fe_user_wx_unionid (wx_unionid)");
    }

    public function down()
    {
        echo "回滚会丢失公众号账号绑定，请先迁移绑定数据。\n";
        return false;
    }
}
