<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace modules\marketing\channel_attribution\model;

use crmeb\basic\BaseModel;
use crmeb\traits\ModelTrait;

class Channel extends BaseModel
{
    use ModelTrait;

    protected $pk = 'id';
    protected $name = 'lsj_channel_attribution_channel';

    public function searchStatusAttr($query, $value): void
    {
        if ($value !== '') {
            $query->where('status', (int)$value);
        }
    }

    public function searchKeywordAttr($query, $value): void
    {
        $value = trim((string)$value);
        if ($value !== '') {
            $query->whereLike('name|code', '%' . $value . '%');
        }
    }
}
