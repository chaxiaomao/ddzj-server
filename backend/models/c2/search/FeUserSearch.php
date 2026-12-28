<?php

namespace backend\models\c2\search;

use backend\models\c2\entity\FeUser;
use cza\base\models\statics\EntityModelStatus;
use yii\data\ActiveDataProvider;
use yii\web\BadRequestHttpException;

/** Codex：提供后台用户列表的搜索、排序和服务端分页。 */
class FeUserSearch extends \common\models\c2\search\FeUserSearch
{
    public $keyword;

    public function rules()
    {
        return [
            [['id'], 'integer', 'min' => 1],
            [['keyword', 'username', 'display_name', 'mobile_number'], 'string', 'max' => 255],
            ['status', 'in', 'range' => [EntityModelStatus::STATUS_ACTIVE, EntityModelStatus::STATUS_INACTIVE]],
        ];
    }

    public function search($params)
    {
        $this->load($params);
        if (!$this->validate()) {
            $errors = $this->getFirstErrors();
            throw new BadRequestHttpException(reset($errors));
        }

        $query = FeUser::find()->select(FeUser::ADMIN_FIELDS)
            ->andFilterWhere(['id' => $this->id, 'mobile_number' => $this->mobile_number])
            ->andFilterWhere(['like', 'username', $this->username])
            ->andFilterWhere(['like', 'display_name', $this->display_name]);

        $keyword = trim((string) $this->keyword);
        if ($keyword !== '') {
            $matches = ['or', ['like', 'username', $keyword], ['like', 'display_name', $keyword], ['mobile_number' => $keyword]];
            if (preg_match('/^[1-9][0-9]{0,18}$/D', $keyword)) {
                $matches[] = ['id' => $keyword];
            }
            $query->andWhere($matches);
        }

        if ((int) $this->status === EntityModelStatus::STATUS_ACTIVE) {
            $query->active();
        } elseif ((int) $this->status === EntityModelStatus::STATUS_INACTIVE) {
            $query->andWhere(['or', ['<>', 'status', EntityModelStatus::STATUS_ACTIVE], ['status' => null]]);
        }

        $sortAttributes = ['id'];
        foreach (['username', 'registered_at', 'last_login_at'] as $field) {
            $sortAttributes[$field] = [
                'asc' => [$field => SORT_ASC, 'id' => SORT_ASC],
                'desc' => [$field => SORT_DESC, 'id' => SORT_DESC],
            ];
        }

        return new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'params' => $params,
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => $sortAttributes,
            ],
            'pagination' => [
                'params' => $params,
                'pageSizeParam' => 'pageSize',
                'defaultPageSize' => 20,
                'pageSizeLimit' => [1, 50],
            ],
        ]);
    }
}
