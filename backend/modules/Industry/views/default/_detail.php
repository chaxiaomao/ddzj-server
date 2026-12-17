<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="industry-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'type',
            'name',
            'label',
            'image',
            'status',
            'position',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

