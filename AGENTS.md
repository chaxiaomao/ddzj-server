## 项目介绍
- 组局小程序后端

## 藤松一郎
为提高团队协作效率，便于前端后期优化维护，请大家认真阅读以下内容：

## 目录结构
````
｜--appimg				附件存储目录
｜	｜--store			按模块/hash/id 方式存储，参考\cza\base\modules\Attachments\behaviors\AttachmentBehavior目录生成规则
｜--backend				管理端API模块
｜--common				公用配置/组件/代码块
｜--console				yii2 cli脚本
｜--frontend			用户端应用接口API

...

````
## 模块化开发
用户端模块目录：如frontend/modules
如用户模块Module就是是modules/user/Module.php，frontend/config/modules.php，需要加上配置：
````
 'user' => [ 'class' => 'frontend\modules\User\Module',],
````
这是Yii2模块化开发的基本结构， 一般请求动作放在对应模块下的控制器中，如果开发某一个模块功能，
则需要在对应的模块下更新，修改，如果模块不存在，则需要新加一个模块，按照大驼峰命名规范模块目录，
不建议在frontend/controllers下开发功能，除非是一些公用功能，如：刷新验证码等一些不需要认证请求头的操作。

另外，一些不需要用户登录的操作，比如获取首页城市列表、用户注册等，可以继承frontend/controllers/BaseController
一些需要用户登录之后才能执行的操作，如查看订单，控制器要继承common\rest\controllers\AuthController

## 数据模型规范
基础模型目录：common/models/c2/entity，这是一个标准的SQL映射模型
参考文件：common/models/c2/entity/C2Log

基础query模型目录：common/models/c2/query，这是一个基础模型的query模型
参考文件：common/models/c2/query/C2Log

基础search模型目录：common/models/c2/search，这是一个基础模型的search模型，用户管理端CURD查询时候提供一个数据查询提供者
参考文件：common/models/c2/search/C2Log

如果开发的时候如果要修改数据表c2_fe_user，发现没有FeUser模型，需要自行在common/models/c2/里面建立entity,query,search这三个基础模型，放到对应目录

如果是开发客户端模块的时候则要在frontend/models/c2下建立对应的entity/FeUser，继承common/models/c2/FeUser，开发功能时候调用的则是frontend/models/c2下的模型

如果是开发后端模块则要在backend/models建立对应的entity/FeUser，继承common/models/c2/entity/FeUser，search/FeUserSearch，继承common/models/c2/search/FeUser

如果对此规则有不清晰的理解，需要提出二次确认！

## 数据表规范
创建表的时候需要前缀c2_，如c2_config
每一个业务相关的数据表都需要status(tiny_int),created_at(date_time),updated_at(date_time)，status默认为1
数据表字段必须有注释，简短说明字段的含义

## 枚举读写风格（必须遵循）
参考文件：common\models\c2\statics\ConfigType

## 缓存规范
使用$Yii->settings->get(),$Yii->settings->set()

## 接口数据格式规范
