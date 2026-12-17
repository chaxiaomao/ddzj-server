<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model common\models\c2\search\VipOrderSearch */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="vip-order-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'pay_type') ?>

    <?= $form->field($model, 'uid') ?>

    <?= $form->field($model, 'order_no') ?>

    <?= $form->field($model, 'promo_code_id') ?>

    <?php // echo $form->field($model, 'promo_code') ?>

    <?php // echo $form->field($model, 'total_amount') ?>

    <?php // echo $form->field($model, 'pay_amount') ?>

    <?php // echo $form->field($model, 'request') ?>

    <?php // echo $form->field($model, 'response') ?>

    <?php // echo $form->field($model, 'notify') ?>

    <?php // echo $form->field($model, 'search_result') ?>

    <?php // echo $form->field($model, 'ext') ?>

    <?php // echo $form->field($model, 'memo') ?>

    <?php // echo $form->field($model, 'pay_state') ?>

    <?php // echo $form->field($model, 'created_at') ?>

    <?php // echo $form->field($model, 'updated_at') ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app.c2', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton(Yii::t('app.c2', 'Reset'), ['class' => 'btn btn-default']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
