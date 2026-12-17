<?php

use backend\modules\Admin\widgets\EntityDetail;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model \backend\modules\Admin\model\Permission */

if ($model->isNewRecord) {
    $this->title = Yii::t('app.c2', '{actionTips} {modelClass}: ', ['actionTips' => Yii::t('app.c2', 'Create'), 'modelClass' => Yii::t('app.c2', 'Permission'),]);
    $this->params['breadcrumbs'][] = ['label' => Yii::t('app.c2', 'Permission'), 'url' => ['index']];
    $this->params['breadcrumbs'][] = $this->title;
} else {
    $this->title = Yii::t('app.c2', '{actionTips} {modelClass}: ', ['actionTips' => Yii::t('app.c2', 'Update'), 'modelClass' => Yii::t('app.c2', 'Permission'),]) . ' ' . $model->name;
    $this->params['breadcrumbs'][] = ['label' => Yii::t('app.c2', 'Permission'), 'url' => ['index']];
    $this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->name]];
    $this->params['breadcrumbs'][] = Yii::t('app.c2', 'Update');
}
?>

<?php Pjax::begin(['id' => 'entity-attachment-pjax', 'enablePushState' => false]) ?>

<?php
echo EntityDetail::widget([
    'model' => $model,
]);
?>
<?php
$js = "";
$js .= "jQuery('{$model->getDetailPjaxName(true)}').off('pjax:send').on('pjax:send', function(){jQuery.fn.czaTools('showLoading', {selector:'.modal-content', 'msg':''});});\n";
$js .= "jQuery('{$model->getDetailPjaxName(true)}').off('pjax:complete').on('pjax:complete', function(){jQuery.fn.czaTools('hideLoading', {selector:'.modal-content'});});\n";
$this->registerJs($js);
?>
<?php Pjax::end() ?>

