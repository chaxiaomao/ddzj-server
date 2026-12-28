<?php

namespace backend\modules\BlindBoxParty\controllers;

use backend\models\c2\entity\BlindBoxPartyGroup;
use backend\models\c2\search\BlindBoxPartyGroupSearch;
use backend\modules\BlindBoxParty\services\PartyMatching;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use yii\base\DynamicModel;
use yii\web\BadRequestHttpException;

/** Codex：组局匹配摘要、执行和成员管理，路由权限由后台 AccessControl 校验。 */
class MatchController extends AuthController
{
    public $modelClass = BlindBoxPartyGroup::class;

    protected function verbs()
    {
        return [
            'preview' => ['GET'],
            'execute' => ['POST'],
            'create-table' => ['POST'],
            'detail' => ['GET'],
            'save' => ['POST'],
            'remove' => ['POST'],
        ];
    }

    public function actionPreview()
    {
        $params = $this->query();
        return ResponseDatum::getSuccessDatum(PartyMatching::preview((string) $params->id));
    }

    public function actionExecute()
    {
        $params = $this->query();
        $id = (string) $params->id;
        return ResponseDatum::getSuccessDatum($params->group_id === null
            ? PartyMatching::execute($id)
            : PartyMatching::matchTable($id, $this->groupId($params)));
    }

    public function actionCreateTable()
    {
        $params = $this->query();
        $expectedCount = Yii::$app->request->post('expected_table_count');
        if (!is_int($expectedCount) || $expectedCount < 0) {
            throw new BadRequestHttpException('缺少有效的桌子数量，请刷新后重试。');
        }
        return ResponseDatum::getSuccessDatum(PartyMatching::createTable((string) $params->id, $expectedCount, $params->session_key));
    }

    public function actionDetail()
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        $params = $this->query();
        return ResponseDatum::getSuccessDatum(PartyMatching::details(
            (string) $params->id, $params->group_id === null ? null : (string) $params->group_id, (int) $params->page, $params->session_key
        ));
    }

    public function actionSave()
    {
        $params = $this->query();
        $orderIds = Yii::$app->request->post('order_ids');
        $table = Yii::$app->request->post('table');
        $location = Yii::$app->request->post('location');
        if ($table !== null || $location !== null) {
            if ($orderIds !== null || ($table !== null && $location !== null) || !is_array($table ?? $location)) {
                throw new BadRequestHttpException('请单独提交桌位信息。');
            }
            PartyMatching::saveTable((string) $params->id, $this->groupId($params), $this->validateTable($table ?? $location));
            return ResponseDatum::getSuccessDatum();
        }
        if (!is_array($orderIds) || !$orderIds || count($orderIds) > 65535) {
            throw new BadRequestHttpException('请选择要加入的报名成员。');
        }

        $unique = [];
        foreach ($orderIds as $id) {
            $id = $this->orderId($id);
            if (isset($unique[$id])) {
                throw new BadRequestHttpException('所选成员重复，请重新选择。');
            }
            $unique[$id] = true;
        }
        PartyMatching::save((string) $params->id, $this->groupId($params), $orderIds);
        return ResponseDatum::getSuccessDatum();
    }

    public function actionRemove()
    {
        $params = $this->query();
        PartyMatching::remove((string) $params->id, $this->groupId($params), $this->orderId(Yii::$app->request->post('order_id')));
        return ResponseDatum::getSuccessDatum();
    }

    /** Codex：允许独立保存名称和备注，填写坐标时须同时填写地点和两项坐标。 */
    private function validateTable(array $input): array
    {
        $attributes = ['table_name', 'remark', 'venue_address', 'venue_longitude', 'venue_latitude'];
        $values = [];
        foreach (array_intersect_key($input, array_flip($attributes)) as $key => $value) {
            $isCoordinate = in_array($key, ['venue_longitude', 'venue_latitude'], true);
            if ($value !== null && !is_string($value) && !($isCoordinate && is_numeric($value))) {
                throw new BadRequestHttpException('桌位信息格式不正确。');
            }
            $value = trim((string) $value);
            $values[$key] = $value === '' ? null : $value;
        }

        $location = array_intersect_key($values, array_flip(['venue_address', 'venue_longitude', 'venue_latitude']));
        if ($location) {
            $location += array_fill_keys(['venue_address', 'venue_longitude', 'venue_latitude'], null);
            $values += $location;
            if (($location['venue_longitude'] !== null || $location['venue_latitude'] !== null)
                && in_array(null, $location, true)) {
                throw new BadRequestHttpException('请填写地点及完整经纬度。');
            }
        }
        if (array_key_exists('venue_publish_now', $input)
            && (!is_bool($input['venue_publish_now']) || ($input['venue_publish_now'] && empty($location['venue_address'])))) {
            throw new BadRequestHttpException('请填写地点后再开启立即公布。');
        }
        if (!$values || array_diff_key($input, array_flip(array_merge($attributes, ['venue_publish_now'])))) {
            throw new BadRequestHttpException('桌位信息格式不正确。');
        }
        $model = (new DynamicModel($values + array_fill_keys($attributes, null)))
            ->addRule('table_name', 'string', ['max' => 100])
            ->addRule('remark', 'string', ['max' => 500])
            ->addRule('venue_address', 'string', ['max' => 255])
            ->addRule(['venue_longitude', 'venue_latitude'], 'match', [
                'pattern' => '/\A[+-]?(?:[0-9]{1,3}(?:\.[0-9]{1,6})?|\.[0-9]{1,6})\z/',
                'message' => '请输入有效坐标，最多六位小数。',
            ])
            ->addRule('venue_longitude', 'number', ['min' => -180, 'max' => 180])
            ->addRule('venue_latitude', 'number', ['min' => -90, 'max' => 90]);
        if (!$model->validate()) {
            throw new BadRequestHttpException(array_values($model->getFirstErrors())[0]);
        }
        if (array_key_exists('venue_publish_now', $input)) {
            $values['venue_publish_now'] = (int) $input['venue_publish_now'];
        }
        return $values;
    }

    private function query(): BlindBoxPartyGroupSearch
    {
        return (new BlindBoxPartyGroupSearch())->loadQuery(Yii::$app->request->queryParams);
    }

    private function groupId(BlindBoxPartyGroupSearch $params): string
    {
        if (empty($params->group_id)) {
            throw new BadRequestHttpException('请选择桌位。');
        }
        return (string) $params->group_id;
    }

    private function orderId($value): string
    {
        if (!is_string($value) || $value === '' || strlen($value) > 32) {
            throw new BadRequestHttpException('报名订单编号无效。');
        }
        return $value;
    }
}
