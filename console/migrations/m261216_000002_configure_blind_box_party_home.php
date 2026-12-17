<?php

use common\models\c2\statics\ConfigType;
use yii\db\Expression;
use yii\db\Migration;
use yii\db\Query;

/** Codex：补齐配置读取依赖的类型字段，并创建组局开放城市目录。 */
class m261216_000002_configure_blind_box_party_home extends Migration
{
    public function safeUp()
    {
        $config = '{{%config}}';
        $schema = $this->db->schema->getTableSchema($config, true);
        if (!isset($schema->columns['type'])) {
            $this->addColumn($config, 'type', $this->tinyInteger()->notNull()
                ->defaultValue(ConfigType::TYPE_DEFAULT)->comment('配置类型，0 为按需加载，1 为全局读取'));
        }
        $code = 'home_blind_box_party_filter';
        $configQuery = (new Query())->from($config)->where(['code' => $code]);
        if (!$configQuery->exists($this->db)) {
            $this->insert($config, [
                'code' => $code,
                'type' => ConfigType::TYPE_FREQUENCY,
                'label' => '首页显示组局类型筛选',
                'default_value' => '1',
                'custom_value' => '',
                'memo' => '1=显示，2=隐藏',
                'status' => 1,
                'created_at' => new Expression('CURRENT_TIMESTAMP'),
                'updated_at' => new Expression('CURRENT_TIMESTAMP'),
            ]);
        }

        $table = '{{%blind_box_party_city}}';
        if (!$this->db->schema->getTableSchema($table, true)) {
            $this->createTable($table, [
                'code' => $this->string(6)->notNull()->comment('行政区划编码'),
                'name' => $this->string(32)->notNull()->comment('城市名称'),
                'latitude' => $this->decimal(8, 5)->notNull()->comment('城市中心纬度 WGS84'),
                'longitude' => $this->decimal(8, 5)->notNull()->comment('城市中心经度 WGS84'),
                'position' => $this->smallInteger()->unsigned()->notNull()->defaultValue(0)->comment('展示顺序'),
                'status' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('1 为开放，0 为关闭'),
                'created_at' => $this->dateTime()->notNull()->defaultValue(new Expression('CURRENT_TIMESTAMP'))->comment('创建时间'),
                'updated_at' => $this->dateTime()->notNull()->defaultValue(new Expression('CURRENT_TIMESTAMP'))->comment('更新时间'),
                'PRIMARY KEY ([[code]])',
            ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            $this->addCommentOnTable($table, '组局活动开放城市');
        }
    }

    public function safeDown()
    {
        echo "The city directory and the shared config type cannot be removed automatically.\n";
        return false;
    }
}
