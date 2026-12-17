<?php

/**
 * @link http://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license http://www.yiiframework.com/license/
 */

namespace backend\components;

use common\models\c2\entity\Partner;
use common\models\c2\statics\PartnerType;
use Yii;
use yii\web\User as BaseUser;

/**
 * User is the class for the `user` application component that manages the user authentication status.
 *
 * @author Ben bi <bennybi@qq.com>
 */
class User extends BaseUser {

    private $_attributes = [];

    // public $loginUrl = ['user/login'];
    public $loginUrl = ['admin/user/login'];

    public function getUsername() {

        if (!isset($this->_attributes['username'])) {
            $this->_attributes['username'] = $this->getIdentity()->username;
        }
        return $this->_attributes['username'];
    }
    
//    public function 
//    
//    public function getCurrentEshopId(){
//        
//    }

    public function getAvatarUrl() {

        if (!isset($this->_attributes['avatarUrl'])) {
            $this->_attributes['avatarUrl'] = $this->getIdentity()->profile->getImageUrl();
        }
        return $this->_attributes['avatarUrl'];
    }

    public function getFullname() {
        if (!isset($this->_attributes['fullname'])) {
            $this->_attributes['fullname'] = $this->getIdentity()->profile->getFullname();
        }
        return $this->_attributes['fullname'];
    }

    public function getCurrentUser() {
        return $this->getIdentity();
    }

    public function getPartnerId($except_platform = true)
    {
        /** @var Partner $partner */
        $partner = $this->identity ? $this->identity->partner : null;

        if (!$except_platform) {
            return $partner ? $partner->id : null;
        }

        if ($partner && $partner->type != PartnerType::TYPE_PLATFORM) {
            return $partner->id;
        }

        return null;
    }

    public function getPartner()
    {
        /** @var Partner $partner */
        $partner = $this->identity ? $this->identity->partner : null;
        return $partner;
    }

}
