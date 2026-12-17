<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="news-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'code',
            'type',
            'title',
            'desc',
            'content:ntext',
            'read_num',
            'country',
            'area',
            'start_date',
            'end_date',
            'company_name',
            'contract_name',
            'contract_numer',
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

