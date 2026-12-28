<?php

/**
 * @copyright Copyright &copy; Gogodigital Srls
 * @company Gogodigital Srls - Wide ICT Solutions
 * @website http://www.gogodigital.it
 * @github https://github.com/cinghie/yii2-user-extended
 * @license GNU GENERAL PUBLIC LICENSE VERSION 3
 * @package yii2-user-extended
 * @version 0.6.0
 */

namespace backend\modules\Admin\model;

use yii\data\ActiveDataProvider;
use yii\db\Query;
use yii\helpers\ArrayHelper;

class BeUserSearch extends BeUser {

    /** @inheritdoc */
    public function rules() {
        return [
            'fieldsSafe' => [['username', 'firstname', 'lastname', 'birthday', 'email', 'rule', 'registration_ip', 'created_at', 'last_login_at','mobile_number', 'status'], 'safe'],
            'createdDefault' => ['created_at', 'default', 'value' => null],
            'lastloginDefault' => ['last_login_at', 'default', 'value' => null],
        ];
    }

    /**
     * @param $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $filters = $params[$this->formName()] ?? [];
        if (!is_array($filters)) {
            throw new \yii\web\BadRequestHttpException('搜索条件无效。');
        }
        foreach (['keyword', 'username', 'email', 'status', 'rule', 'registration_ip'] as $field) {
            if (isset($filters[$field]) && !is_scalar($filters[$field])) {
                throw new \yii\web\BadRequestHttpException('搜索条件无效。');
            }
        }

        $query = (new Query())->select(BeUser::ADMIN_FIELDS)->from(BeUser::tableName());
        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $matches = ['or', ['like', 'username', $keyword], ['like', 'email', $keyword]];
            if (preg_match('/^[1-9][0-9]{0,18}$/D', $keyword)) {
                $matches[] = ['id' => $keyword];
            }
            $query->andWhere($matches);
        }
        $query->andFilterWhere(['like', 'username', $filters['username'] ?? null])
            ->andFilterWhere(['like', 'email', $filters['email'] ?? null])
            ->andFilterWhere(['registration_ip' => $filters['registration_ip'] ?? null]);
        $active = \cza\base\models\statics\EntityModelStatus::STATUS_ACTIVE;
        if (($filters['status'] ?? '') === 'active') {
            $query->andWhere(['status' => $active, 'blocked_at' => null]);
        } elseif (($filters['status'] ?? '') === 'inactive') {
            $query->andWhere(['or', ['<>', 'status', $active], ['not', ['blocked_at' => null]]]);
        } else {
            $query->andFilterWhere(['status' => $filters['status'] ?? null]);
        }
        if (isset($filters['rule']) && $filters['rule'] !== '') {
            $manager = \Yii::$app->authManager;
            $role = $manager->getRole((string) $filters['rule']);
            $ids = (new Query())->select('user_id')->from($manager->assignmentTable)
                ->where(['item_name' => $role ? $role->name : null]);
            $query->andWhere(['in', 'id', $ids]);
        }

        return new ActiveDataProvider([
            'query' => $query,
            'key' => 'id',
            'pagination' => ['params' => $params, 'pageSizeParam' => 'pageSize', 'defaultPageSize' => 20, 'pageSizeLimit' => [1, 50]],
            'sort' => [
                'params' => $params,
                'attributes' => ['id', 'username', 'email', 'created_at', 'last_login_at'],
                'defaultOrder' => ['id' => SORT_DESC],
            ],
        ]);
    }

    /**
     * Returns list of item names.
     *
     * @return array
     */
    public function getNameList() {
        $rows = (new Query)
                ->select(['name'])
                ->andWhere(['type' => 1])
                ->andWhere('name != "public"')
                ->from(\Yii::$app->authManager->itemTable)
                ->all();

        return ArrayHelper::map($rows, 'name', 'name');
    }

}
