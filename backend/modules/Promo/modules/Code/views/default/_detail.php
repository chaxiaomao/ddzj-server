<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="promo-code-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'type',
            'label',
            'code',
            'promo_by',
            'used_by',
            'created_by',
            'data:ntext',
            'memo',
            'status',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

