<?php

namespace common\models\c2\query;

use LogicException;
use yii\db\ActiveQuery;

class LockingActiveQuery extends ActiveQuery
{
    /** Codex：在当前事务中锁定查询命中的记录，条件和参数由 Yii 查询构造器生成。 */
    public function oneForUpdate()
    {
        $modelClass = $this->modelClass;
        $db = $modelClass::getDb();
        if ($db->getTransaction() === null) {
            throw new LogicException('Row locking requires an active transaction.');
        }

        [$sql, $params] = $db->getQueryBuilder()->build($this);
        return $modelClass::findBySql($sql . ' FOR UPDATE', $params)->noCache()->one($db);
    }
}
