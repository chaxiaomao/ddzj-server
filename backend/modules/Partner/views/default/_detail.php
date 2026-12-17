<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="partner-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'type',
            'name',
            'ext:ntext',
            'memo',
            'status',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

