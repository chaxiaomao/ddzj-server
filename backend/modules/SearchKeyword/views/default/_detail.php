<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="search-keyword-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'parent_id',
            'type',
            'name',
            'label',
            'position',
            'status',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

