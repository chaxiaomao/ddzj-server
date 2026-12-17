<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="fe-user-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'type',
            'username',
            'gender',
            'birthday',
            'password_hash',
            'auth_key',
            'access_token',
            'password_reset_token',
            'sms_receipt',
            'city_id',
            'province_id',
            'district_id',
            'vx_union_id',
            'vx_open_id',
            'vx_mini_id',
            'avatar',
            'nickname',
            'mobile_number',
            'register_at',
            'registration_ip',
            'last_login_at',
            'last_login_ip',
            'registration_src_type',
            'position',
            'status',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

