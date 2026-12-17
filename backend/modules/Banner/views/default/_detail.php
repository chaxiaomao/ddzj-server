<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="banner-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'type',
            'desc:ntext',
            'href_url:url',
            'img_url:url',
            'data:ntext',
            'position',
            'status',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

