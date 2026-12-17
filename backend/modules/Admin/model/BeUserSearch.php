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
    public function search($params) {
        $query = self::find();
       //$query->select('*');
       //  $query->joinWith('profile');

        // Add default Order
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => isset($params['pageSize']) ? $params['pageSize'] : 10, // 每页显示的记录数，您可以根据需要更改此值
            ],
        ]);

        // Override Sort Attributes
        $dataProvider->setSort([
            'attributes' => [
                'id',
                'username',
                'firstname',
                'lastname',
                'birthday',
                'email',
                'rule',
                'mobile_number',
                // 'created_at' => [
                //     'asc' => ['{{%be_user}}.created_at' => SORT_ASC],
                //     'desc' => ['{{%be_user}}.created_at' => SORT_DESC],
                // ],
                'last_login_at'
            ],
            'defaultOrder' => [
                'id' => SORT_DESC
            ],
        ]);

        if (!($this->load($params) && $this->validate())) {
            return $dataProvider;
        }

//        if ($this->created_at !== null) {
//            $date = strtotime($this->created_at);
//            $query->andFilterWhere(['between', 'created_at', $date, $date + 3600 * 24]);
//        }

        $query->andFilterWhere(['like', 'username', $this->username])
                ->andFilterWhere(['like', 'profile.firstname', $this->firstname])
                ->andFilterWhere(['like', 'profile.lastname', $this->lastname])
                ->andFilterWhere(['like', 'profile.birthday', $this->birthday])
                ->andFilterWhere(['like', 'email', $this->email])
                // ->andFilterWhere(['like','{{%be_user}}.mobile_number',$this->mobile_number])
                ->andFilterWhere(['registration_ip' => $this->registration_ip]);

        if ($this->rule !== "") {
            $query->andWhere('`id` IN (
                SELECT {{%auth_assignment}}.user_id FROM {{%auth_assignment}} 
                WHERE {{%auth_assignment}}.`item_name` = "' . $this->rule . '")'
            );
        }

        // Print SQL query
        //Svar_dump($query->createCommand()->sql); exit();
        return $dataProvider;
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
