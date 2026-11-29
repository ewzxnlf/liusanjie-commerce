<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace modules\marketing\channel_attribution\model;

use crmeb\basic\BaseModel;
use crmeb\traits\ModelTrait;

class ChannelCode extends BaseModel
{
    use ModelTrait;

    protected $pk = 'id';
    protected $name = 'lsj_channel_attribution_code';

    public function searchChannelIdAttr($query, $value): void
    {
        if ((int)$value > 0) {
            $query->where('channel_id', (int)$value);
        }
    }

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
