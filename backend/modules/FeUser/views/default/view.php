<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model common\models\c2\entity\FeUser */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app.2', 'Fe Users'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="fe-user-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app.2', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a(Yii::t('app.2', 'Delete'), ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => Yii::t('app.2', 'Are you sure you want to delete this item?'),
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?=  $this->render('_detail', ['model' => $model]); ?>

</div>
