<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="country-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'code',
            'name',
            'label',
            'continent',
            'region',
            'surface_area',
            'indep_year',
            'population',
            'life_expectancy',
            'gnp_old',
            'local_name',
            'government_form',
            'head_of_state',
            'capital',
            'gnp',
            'status',
            'position',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

