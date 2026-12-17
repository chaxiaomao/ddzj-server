<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="terms-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'name',
            'slug',
            'taxonomy',
            'description',
            'parent_id',
            'position',
    ],
    ]) ?>

</div>

