<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace modules\marketing\channel_attribution\controller\user\v1;

use modules\marketing\channel_attribution\service\ChannelCodeServices;

class ChannelResolveController
{
    protected ChannelCodeServices $services;

    public function __construct(ChannelCodeServices $services)
    {
        $this->services = $services;
    }

    public function resolve(string $code)
    {
        return app('json')->success($this->services->resolve($code));
    }
}
