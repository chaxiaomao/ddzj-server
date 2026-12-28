<?php

use yii\db\Migration;

class m261226_000001_add_party_venue_coordinates extends Migration
{
    public function up()
    {
        $this->addColumn('{{%blind_box_party}}', 'venue_longitude', $this->decimal(9, 6)->comment('相约地点经度'));
        $this->addColumn('{{%blind_box_party}}', 'venue_latitude', $this->decimal(8, 6)->comment('相约地点纬度'));
    }

    public function down()
    {
        $this->dropColumn('{{%blind_box_party}}', 'venue_latitude');
        $this->dropColumn('{{%blind_box_party}}', 'venue_longitude');
    }
}
