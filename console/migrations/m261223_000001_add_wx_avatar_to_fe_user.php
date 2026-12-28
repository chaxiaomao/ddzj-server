<?php

use yii\db\Migration;

/** Codex：保存微信选择的头像，不依赖服务器上传目录。 */
class m261223_000001_add_wx_avatar_to_fe_user extends Migration
{
    public function up()
    {
        $this->addColumn('{{%fe_user}}', 'wx_avatar', 'MEDIUMTEXT NULL COMMENT "微信头像图像数据"');
    }

    public function down()
    {
        $this->dropColumn('{{%fe_user}}', 'wx_avatar');
    }
}
