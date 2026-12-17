<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="vip-order-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'pay_type',
            'uid',
            'order_no',
            'promo_code_id',
            'promo_code',
            'total_amount',
            'pay_amount',
            'request:ntext',
            'response:ntext',
            'notify:ntext',
            'search_result:ntext',
            'ext:ntext',
            'memo',
            'pay_state',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

