<?php

use kartik\grid\GridView;
use yii\bootstrap\Modal;
use yii\helpers\Html;
use yii\helpers\Url;
use cza\base\models\statics\OperationEvent;


/* @var $this yii\web\View */
/* @var $searchModel \backend\modules\Admin\model\Permission */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app.c2', 'Routes');
$this->params['breadcrumbs'][] = $searchModel->name;
$this->params['breadcrumbs'][] = $this->title;
?>

    <div>

        <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

        <?php
        echo GridView::widget([
            'dataProvider' => $dataProvider,
            // 'filterModel' => $searchModel,
            'id' => 'p_routes',
            'summary' => Yii::t('app.c2', 'Showing <b>{begin, number}-{end, number}</b> of <b>{totalCount, number}</b> {totalCount, plural, one{{item}} other{{items}}}.'),
            'pjax' => true,
            'hover' => true,
            'showPageSummary' => true,
            'panel' => ['type' => GridView::TYPE_PRIMARY, 'heading' => Yii::t('app.c2', 'Items')],
            'toolbar' => [

                [
                    'content' =>
                        Html::a('<i class="glyphicon glyphicon-plus"></i>', ['edit-route', 'id' => $searchModel->name], [
                            'data-pjax' => '0',
                            'class' => 'btn btn-success edit-route',
                            'title' => Yii::t('app.c2', 'Add')
                        ]) . ' ' .
                        Html::a('<i class="glyphicon glyphicon-repeat"></i>', Url::current(), [
                            'id' => 'p_routes-refresh',
                            'class' => 'btn btn-default',
                            'title' => Yii::t('app.c2', 'Reset Grid')
                        ]),
                ],
                '{export}',
                '{toggleData}',
            ],
            'exportConfig' => [],
            'columns' => [
                // ['class' => 'kartik\grid\CheckboxColumn'],
                ['class' => 'kartik\grid\SerialColumn'],
                // [
                //     'class' => 'kartik\grid\ExpandRowColumn',
                //     'expandIcon' => '<span class="fa fa-plus-square-o"></span>',
                //     'collapseIcon' => '<span class="fa fa-minus-square-o"></span>',
                //     'detailUrl' => Url::toRoute('detail'),
                //     'value' => function ($model, $key, $index, $column) {
                //         return GridView::ROW_COLLAPSED;
                //     },
                // ],
                // 'id',
                'name',
                'description:ntext',
                // 'rule_name',
                'data:ntext',
                // 'created_at',
                // 'updated_at',
                [
                    'class' => \backend\components\widgets\grid\ActionColumn::className(),
                    // 'width' => '200px',
                    'template' => '{delete}',
                    'buttons' => [


                    ],
                ],
            ],
        ]);
        ?>
    </div>

<?php
// \yii\bootstrap\Modal::begin([
//     'id' => 'content-edit',
//     'size' => 'modal-lg'
// ]);
//
// \yii\bootstrap\Modal::end();
//
// $js = "";
//
// $js .= "jQuery(document).off('click', 'a.edit-route').on('click', 'a.edit-route', function(e) {
//             e.preventDefault();
//             jQuery('#content-edit').modal('show').find('.modal-content').html('" . Yii::t('app.c2', 'Loading...') . "').load(jQuery(e.currentTarget).attr('href'));
//         });";
//
// $this->registerJs($js);
?>