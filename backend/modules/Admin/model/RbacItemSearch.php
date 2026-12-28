<?php

namespace backend\modules\Admin\model;

use Yii;
use yii\data\ActiveDataProvider;
use yii\db\Expression;
use yii\db\Query;
use yii\web\BadRequestHttpException;

final class RbacItemSearch
{
    public static function search(array $params, int $type, string $formName, string $legacySort): ActiveDataProvider
    {
        $manager = Yii::$app->authManager;
        $filters = $params[$formName] ?? [];
        if (!is_array($filters)) {
            throw new BadRequestHttpException('搜索条件无效。');
        }

        $query = (new Query())->select(['name', 'type', 'description', 'rule_name', 'created_at', 'updated_at'])
            ->from($manager->itemTable)->where(['type' => $type]);
        foreach (['name', 'description', 'rule_name', 'keyword', 'kind'] as $field) {
            if (isset($filters[$field]) && !is_string($filters[$field])) {
                throw new BadRequestHttpException('搜索条件无效。');
            }
        }
        $keyword = trim($filters['keyword'] ?? '');
        if ($keyword !== '') {
            $query->andWhere(['or', ['like', 'name', $keyword], ['like', 'description', $keyword]]);
        }
        foreach (['name', 'description', 'rule_name'] as $field) {
            $query->andFilterWhere(['like', $field, $filters[$field] ?? null]);
        }
        if (($filters['kind'] ?? '') === 'route') {
            $query->andWhere(new Expression("LEFT([[name]], 1) = '/'"));
        } elseif (($filters['kind'] ?? '') === 'business') {
            $query->andWhere(new Expression("LEFT([[name]], 1) <> '/'"));
        }
        $params['sort'] = $params['sort'] ?? $params[$legacySort] ?? null;

        return new ActiveDataProvider([
            'db' => $manager->db,
            'query' => $query,
            'key' => 'name',
            'pagination' => ['params' => $params, 'pageSizeParam' => 'pageSize', 'defaultPageSize' => 20, 'pageSizeLimit' => [1, 50]],
            'sort' => [
                'params' => $params,
                'attributes' => [
                    'name',
                    'created_at' => ['asc' => ['created_at' => SORT_ASC, 'name' => SORT_ASC], 'desc' => ['created_at' => SORT_DESC, 'name' => SORT_ASC]],
                    'updated_at' => ['asc' => ['updated_at' => SORT_ASC, 'name' => SORT_ASC], 'desc' => ['updated_at' => SORT_DESC, 'name' => SORT_ASC]],
                ],
                'defaultOrder' => ['name' => SORT_ASC],
            ],
        ]);
    }
}
