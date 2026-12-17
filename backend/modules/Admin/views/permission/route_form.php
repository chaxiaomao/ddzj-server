<?php

use kartik\widgets\ActiveForm;
use yii\db\Expression;
use yii\helpers\Html;
use kartik\builder\Form;
use cza\base\models\statics\OperationEvent;
use cza\base\widgets\ui\adminlte2\InfoBox;
use yii\widgets\Pjax;

/** @var \backend\modules\Admin\model\AuthItem $model */
$messageName = $model->getMessageName();


?>
<h3><?= Yii::t('app.c2', 'Add Route') ?></h3>
<?php Pjax::begin(['id' => 'entity-attachment-pjax', 'enablePushState' => false]) ?>

<?php
$form = ActiveForm::begin([
    'action' => ['edit-route', 'id' => $model->name],
    'options' => [
        'id' => $model->getBaseFormName(),
        'data-pjax' => true,
    ]]);
?>

<div class="<?= $model->getPrefixName('form') ?>">
    <?php if (Yii::$app->session->hasFlash($messageName)): ?>
        <?php
        if (!$model->hasErrors()) {
            echo InfoBox::widget([
                'withWrapper' => false,
                'messages' => Yii::$app->session->getFlash($messageName),
            ]);


        } else {
            echo InfoBox::widget([
                'withWrapper' => false,
                'defaultMessageType' => InfoBox::TYPE_WARNING,
                'messages' => Yii::$app->session->getFlash($messageName),
            ]);
        }
        $this->registerJs("jQuery('#p_routes-refresh').click();");

        ?>
    <?php endif; ?>

    <div class="well">
        <?php
        echo Form::widget([
            'model' => $model,
            'form' => $form,
            'columns' => 2,
            'attributes' => [
                'parent' => ['type' => Form::INPUT_TEXT, 'value' => $model->parent, 'options' => ['placeholder' => $model->getAttributeLabel('name')]],
                'name' => [
                    'type' => Form::INPUT_WIDGET,
                    'widgetClass' => \kartik\select2\Select2::className(),
                    'tabindex' => false,
                    'pluginOptions' => [
                        'allowClear' => true,
                        'multiple' => true,
                    ],
                    'options' => [
                        'data' => ['' => ''] + \backend\modules\Admin\model\AuthItem::getHashMap('name', 'name', ['like', 'name', new Expression('"/%"')]),
                    ],
                ],

                'rule_name' => ['type' => Form::INPUT_TEXT, 'options' => ['placeholder' => $model->getAttributeLabel('rule_name')]],
                'description' => ['type' => Form::INPUT_TEXTAREA, 'options' => ['placeholder' => $model->getAttributeLabel('description')]],
                'data' => ['type' => Form::INPUT_TEXTAREA, 'options' => ['placeholder' => $model->getAttributeLabel('data')]],
            ]
        ]);
        ?>

        <?php


        echo Html::beginTag('div', ['class' => 'box-footer']);
        echo Html::submitButton('<i class="fa fa-save"></i> ' . Yii::t('app.c2', 'Save'), ['type' => 'button', 'class' => 'btn btn-primary pull-right']);
        echo Html::a('<i class="fa fa-window-close-o"></i> ' . Yii::t('app.c2', 'Close'), ['index'], ['data-pjax' => '0', 'data-dismiss' => 'modal', 'class' => 'btn btn-default pull-right', 'title' => Yii::t('app.c2', 'Close'),]);
        echo Html::endTag('div');
        ?>


    </div>
</div>
<?php ActiveForm::end(); ?>

<?php
$js = "";
$js .= "jQuery('{$model->getDetailPjaxName(true)}').off('pjax:send').on('pjax:send', function(){jQuery.fn.czaTools('showLoading', {selector:'.modal-content', 'msg':''});});\n";
$js .= "jQuery('{$model->getDetailPjaxName(true)}').off('pjax:complete').on('pjax:complete', function(){jQuery.fn.czaTools('hideLoading', {selector:'.modal-content'});});\n";
$this->registerJs($js);
?>
<?php Pjax::end() ?>



