<?php

use yii\bootstrap\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var \backend\modules\Admin\model\AuthItem $model */

// \backend\modules\Admin\components\AdminAsset::register($this);
// \kartik\base\AnimateAsset::register($this);

// $route = new \backend\modules\Admin\components\rbac\route\Route();
$opts = Json::htmlEncode([
    'items' => $model->getItems($model->name),
]);
$this->registerJs("var _opts = {$opts};");
$this->registerJs($this->render('_script.js'));
$animateIcon = ' <i class="glyphicon glyphicon-refresh glyphicon-refresh-animate"></i>';
?>

<style>

</style>
<div class="row">
    <div class="col-sm-5">
        <div class="input-group">
            <input id="inp-route" type="text" class="form-control"
                   placeholder="<?= Yii::t('rbac-admin', 'New route(s)'); ?>">
            <span class="input-group-btn">
                <?= Html::a(Yii::t('rbac-admin', 'Add') . $animateIcon, ['create-route', 'id' => $model->name], [
                    'class' => 'btn btn-success',
                    'id' => 'btn-new',
                ]); ?>
            </span>
        </div>
    </div>
</div>
<p>&nbsp;</p>
<div class="row">
    <div class="col-sm-5">
        <div class="input-group">
            <input class="form-control search" data-target="available"
                   placeholder="<?= Yii::t('rbac-admin', 'Search for available'); ?>">
            <span class="input-group-btn">
                <?= Html::a('<span class="glyphicon glyphicon-refresh"></span>', ['refresh-route', 'id' => $model->name], [
                    'class' => 'btn btn-default',
                    'id' => 'btn-refresh',
                ]); ?>
            </span>
        </div>
        <select multiple size="20" class="form-control list" data-target="available"></select>
    </div>
    <div class="col-sm-1">
        <?= Html::a('&gt;&gt;' . $animateIcon, ['assign-route', 'id' => $model->name], [
            'class' => 'btn btn-default btn-full btn-assign add',
            'data-target' => 'available',
            'title' => Yii::t('rbac-admin', 'Assign'),
        ]); ?>
        <?= Html::a('&lt;&lt;' . $animateIcon, ['remove-route', 'id' => $model->name], [
            'class' => 'btn btn-default btn-assign remove',
            'data-target' => 'assigned',
            'title' => Yii::t('rbac-admin', 'Remove'),
        ]); ?>
    </div>
    <div class="col-sm-5">
        <input class="form-control search" data-target="assigned"
               placeholder="<?= Yii::t('rbac-admin', 'Search for assigned'); ?>">
        <select multiple size="20" class="form-control list" data-target="assigned"></select>
    </div>
</div>
