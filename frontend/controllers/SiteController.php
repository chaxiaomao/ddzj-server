<?php

namespace frontend\controllers;

use common\components\actions\SmsAction;
use common\models\c2\statics\BlindBoxPartyKindType;
use frontend\models\c2\entity\BlindBoxPartyCity;
use frontend\models\c2\search\BlindBoxPartySearch;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use yii\web\Response;

/**
 * Site controller
 */
class SiteController extends BaseController
{

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            // 'error' => [
            //     'layout' => '/main',
            //     'class' => 'yii\web\ErrorAction',
            // ],
            'captcha' => [
                'class' => 'frontend\components\widgets\CaptchaAction',
                'minLength' => 4,
                'maxLength' => 4,
                'offset' => 6,
                // 'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
            'sms-send' => [
                'class' => SmsAction::className(),
            ]
        ];
    }

    /** Codex：为首页返回城市目录、配置、类型和首屏分页。 */
    public function actionOverview()
    {
        $cities = BlindBoxPartyCity::openCatalog();
        $cityCodes = array_column($cities, 'code');
        $defaultCityCode = in_array('310100', $cityCodes, true) ? '310100' : ($cityCodes[0] ?? '');
        $showPartyFilters = (int) Yii::$app->settings->get('home_blind_box_party_filter', 1) === 2 ? 2 : 1;
        $kinds = BlindBoxPartyKindType::getData();
        $query = Yii::$app->request->get('BlindBoxPartySearch', []);
        $query = is_array($query) ? $query : [];
        $cityCode = $query['city_code'] ?? '';
        $cityCode = in_array($cityCode, $cityCodes, true) ? $cityCode : $defaultCityCode;
        $kind = $query['kind'] ?? '';
        $kind = $showPartyFilters === 1 && is_string($kind) && isset($kinds[$kind]) ? $kind : 'all';

        $parties = [];
        $pagination = ['currentPage' => 1, 'pageCount' => 0, 'perPage' => 20, 'totalCount' => 0];
        if ($cityCode !== '') {
            $filters = ['city_code' => $cityCode];
            if ($kind !== 'all') {
                $filters['kind'] = $kind;
            }
            $search = new BlindBoxPartySearch();
            $provider = $search->search(['BlindBoxPartySearch' => $filters, 'page' => 1, 'per-page' => 20]);
            $parties = array_map(static function ($party) { return $party->toArray(); }, $provider->getModels());
            $pages = $provider->getPagination();
            $pagination = [
                'currentPage' => $pages->getPage() + 1,
                'pageCount' => $pages->getPageCount(),
                'perPage' => $pages->getPageSize(),
                'totalCount' => (int) $provider->getTotalCount(),
            ];
        }

        return ResponseDatum::getSuccessDatum([
            'cityCatalog' => ['defaultCityCode' => $defaultCityCode, 'cities' => $cities],
            'cityCode' => $cityCode,
            'showPartyFilters' => $showPartyFilters,
            'partyKinds' => array_values($kinds),
            'kind' => $kind,
            'blind_box_parties' => $parties,
            'pagination' => $pagination,
            'stats' => [
                ['key' => 'cities', 'label' => '', 'value' => ''],
                ['key' => 'parties', 'label' => '', 'value' => ''],
            ],
            'profile' => ['nickname' => '', 'verified' => false, 'attendedCount' => 0],
            'myActivities' => [],
            'messages' => [],
        ]);
    }

    public function actionError()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $exception = Yii::$app->errorHandler->exception;
        return ResponseDatum::getErrorDatum(null, ['msg' => $exception->getMessage()]);
        // return Yii::$app->request->getHostInfo();
    }

}
