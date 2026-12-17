<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="posts-meta-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'posts_id',
            'meta_key',
            'meta_value:ntext',
            'meta_label',
    ],
    ]) ?>

</div>

