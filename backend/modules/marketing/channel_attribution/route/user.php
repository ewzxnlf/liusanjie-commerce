<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

use modules\marketing\channel_attribution\controller\user\v1\ChannelResolveController;
use think\facade\Route;

Route::get('channel-attribution/resolve/:code', [ChannelResolveController::class, 'resolve'])
    ->middleware(\app\http\middleware\AllowOriginMiddleware::class)
    ->middleware(\app\api\middleware\StationOpenMiddleware::class)
    ->option(['mark' => 'channel-attribution', 'mark_name' => '渠道归因', 'real_name' => '解析渠道码']);
