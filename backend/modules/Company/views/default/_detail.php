<?php

use yii\helpers\Html;
use yii\widgets\DetailView;


?>
<div class="company-detail">

    <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
                'id',
            'user_id',
            'name',
            'social_credit_code',
            'address',
            'general',
            'legal_representative',
            'register_capital',
            'register_date',
            'business_detail:ntext',
            'contract_name',
            'contract_mobile',
            'sms_code',
            'tel',
            'email:email',
            'website',
            'state',
            'status',
            'created_at',
            'updated_at',
    ],
    ]) ?>

</div>

