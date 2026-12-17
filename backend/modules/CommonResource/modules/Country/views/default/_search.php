<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model common\models\c2\search\Country */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="country-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'code') ?>

    <?= $form->field($model, 'name') ?>

    <?= $form->field($model, 'label') ?>

    <?= $form->field($model, 'continent') ?>

    <?php // echo $form->field($model, 'region') ?>

    <?php // echo $form->field($model, 'surface_area') ?>

    <?php // echo $form->field($model, 'indep_year') ?>

    <?php // echo $form->field($model, 'population') ?>

    <?php // echo $form->field($model, 'life_expectancy') ?>

    <?php // echo $form->field($model, 'gnp_old') ?>

    <?php // echo $form->field($model, 'local_name') ?>

    <?php // echo $form->field($model, 'government_form') ?>

    <?php // echo $form->field($model, 'head_of_state') ?>

    <?php // echo $form->field($model, 'capital') ?>

    <?php // echo $form->field($model, 'gnp') ?>

    <?php // echo $form->field($model, 'status') ?>

    <?php // echo $form->field($model, 'position') ?>

    <?php // echo $form->field($model, 'created_at') ?>

    <?php // echo $form->field($model, 'updated_at') ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app.c2', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton(Yii::t('app.c2', 'Reset'), ['class' => 'btn btn-default']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
