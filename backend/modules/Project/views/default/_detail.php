<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="project-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'type',
            'label',
            'title',
            'desc',
            'content:ntext',
            'published_at',
            'status',
            'position',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

