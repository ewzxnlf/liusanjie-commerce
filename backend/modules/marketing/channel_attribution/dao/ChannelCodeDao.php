<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace modules\marketing\channel_attribution\dao;

use crmeb\basic\BaseDao;
use modules\marketing\channel_attribution\model\ChannelCode;

class ChannelCodeDao extends BaseDao
{
    protected function setModel(): string
    {
        return ChannelCode::class;
    }
}
