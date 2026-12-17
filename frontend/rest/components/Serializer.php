<?php

/**
 * @link http://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license http://www.yiiframework.com/license/
 */

namespace frontend\rest\components;

use common\rest\models\c2\statics\ResponseDatum;
use yii\base\Arrayable;
use yii\base\Model;
use yii\data\DataProviderInterface;
use yii\rest\Serializer as BaseModel;

/**
 * Serializer converts resource objects and collections into array representation.
 *
 * Serializer is mainly used by REST controllers to convert different objects into array representation
 * so that they can be further turned into different formats, such as JSON, XML, by response formatters.
 *
 * The default implementation handles resources as [[Model]] objects and collections as objects
 * implementing [[DataProviderInterface]]. You may override [[serialize()]] to handle more types.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class Serializer extends BaseModel {

    protected $_metaData = [];
    public $linksEnvelope = 'links';
    public $metaEnvelope = 'meta';
    public $extraDataEnvelope = 'extraData';
    public $modelClass;

    /**
     * Serializes a data provider.
     * @param DataProviderInterface $dataProvider
     * @return array the array representation of the data provider.
     */
    protected function serializeDataProvider($dataProvider) {
        if ($this->preserveKeys) {
            $models = $dataProvider->getModels();
        } else {
            $models = array_values($dataProvider->getModels());
        }
        $models = $this->serializeModels($models);

        if (($pagination = $dataProvider->getPagination()) !== false) {
            $this->addPaginationHeaders($pagination);
        }

        if (\Yii::$app->request->get('page') && (\Yii::$app->request->get('page') > $pagination->getPageCount())) {
            $models = [];
        }

        if ($this->request->getIsHead()) {
            return null;
        } elseif ($this->collectionEnvelope === null) {
            return $models;
        }

        $result = [
            $this->collectionEnvelope => $models,
        ];

        // xun
        // if ($this->modelClass) {
        //     $model = new $this->modelClass;
        //     $result['labels'] = array_values($model->attributeLabels());
        //     $result['sortParam'] = $model->getSortParamName();
        //     $result['pageParam'] = $model->getPageParamName();
        // }

        if ($pagination !== false) {
            return array_merge($result, $this->serializePagination($pagination));
        }

        return $result;
    }

    protected function serializePagination($pagination) {
        $meta = ResponseDatum::getSuccessMeta();
        $meta[$this->extraDataEnvelope] = [
            'totalCount' => $pagination->totalCount,
            'pageCount' => $pagination->getPageCount(),
            'currentPage' => $pagination->getPage() + 1,
            'perPage' => $pagination->getPageSize(),
        ];
        return [
            // $this->linksEnvelope => Link::serialize($pagination->getLinks(true)),
            $this->metaEnvelope => $meta,
        ];
    }

    /**
     * Serializes the validation errors in a model.
     * @param Model $model
     * @return array the array representation of the errors
     */
    protected function serializeModelErrors($model) {
        $this->response->setStatusCode(422, 'Data Validation Failed.');
        $result = [];
        foreach ($model->getFirstErrors() as $name => $message) {
            $result[] = [
                'field' => $name,
                'message' => $message,
            ];
        }

        return $result;
    }

    public function serialize($data) {
        if ($data instanceof Model && $data->hasErrors()) {
            return $this->serializeModelErrors($data);
        } elseif ($data instanceof Arrayable) {
            return $this->serializeModel($data);
        } elseif ($data instanceof DataProviderInterface) {
            return $this->serializeDataProvider($data);
        } elseif (isset($data['data']) && $data['data'] instanceof Model) {
            $data['data'] = $this->serializeModel($data['data']);
        }
        return $data;
    }

}
