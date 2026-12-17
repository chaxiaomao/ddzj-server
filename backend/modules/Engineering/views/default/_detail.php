<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="engineering-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'type',
            'post_name',
            'post_title',
            'post_desc',
            'post_content:ntext',
            'post_by',
            'post_company',
            'post_username',
            'post_tel',
            'post_email:email',
            'post_slug',
            'region_id',
            'country_id',
            'province_id',
            'city_id',
            'district_id',
            'address',
            'read_num',
            'published_at',
            'created_by',
            'updated_by',
            'status',
            'position',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

