<?php

namespace backend\modules\Admin\widgets;

use backend\modules\Admin\model\Assignment;
use backend\modules\Admin\model\BeUser;
use Yii;
use cza\base\widgets\ui\common\part\EntityDetail as DetailWidget;
use yii\web\NotFoundHttpException;

/**
 * Entity Detail Widget
 *
 * @author Ben Bi <ben@cciza.com>
 * @link http://www.cciza.com/
 * @copyright 2014-2016 CCIZA Software LLC
 * @license
 */
class EntityDetail extends DetailWidget
{
    public $withTranslationTabs = false;
    public $withProfileTab = false;
    public $withAssigmentTab = false;

    public function getTabItems() {
        $items = [];


        if ($this->withTranslationTabs) {
            $items[] = $this->getTranslationTabItems();
        }

        if ($this->withProfileTab) {
            $items[] = $this->getProfileTab();
        }

        if ($this->withAssigmentTab) {
            $items[] = $this->withAssigmentTab();
        }

        if ($this->withBaseInfoTab) {
            $items[] = [
                'label' => Yii::t('app.c2', 'Base Information'),
                'content' => $this->controller->renderPartial('_form', [ 'model' => $this->model,]),
                'active' => true,
            ];
        }

        $items[] = [
            'label' => '<i class="fa fa-th"></i> ' . $this->tabTitle,
            'onlyLabel' => true,
            'headerOptions' => [
                'class' => 'pull-left header',
            ],
        ];

        return $items;
    }

    public function withAssigmentTab()
    {
        if (!isset($this->_tabs['ASSIGMENT_TAB'])) {
            if (!$this->model->isNewRecord) {

                if (($user = BeUser::findIdentity($this->model->id)) !== null) {
                    $assigment =  new Assignment($user->id);
                } else {
                    throw new NotFoundHttpException('The requested page does not exist.');
                }

                $this->_tabs['ASSIGMENT_TAB'] = [
                    'label' => Yii::t('app.c2', '{s1} Role', ['s1' => Yii::t('app.c2', 'User')]),
                    'content' => $this->controller->renderPartial('_assigment_form', ['model' => $this->model, 'assigment' => $assigment]),
                    'enable' => true,
                ];
            } else {
                $this->_tabs['ASSIGMENT_TAB'] = [
                    'label' => Yii::t('app.c2', '{s1} Role', ['s1' => Yii::t('app.c2', 'User')]),
                    'content' => "",
                    'enable' => false,
                ];
            }
        }

        return $this->_tabs['ASSIGMENT_TAB'];
    }

}