<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="c2-log-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'level',
            'category',
            'log_time',
            'prefix:ntext',
            'message:ntext',
    ],
    ]) ?>

</div>

